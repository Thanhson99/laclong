import cors from "@fastify/cors";
import Fastify, { type FastifyInstance } from "fastify";
import { ZodError } from "zod";
import { ChatCompletionService } from "../application/chatCompletionService.js";
import { InMemoryModelRegistry } from "../application/modelRegistry.js";
import { MockProviderAdapter } from "../providers/mockProviderAdapter.js";
import { chatCompletionRequestSchema } from "./schemas.js";
import { toOpenAiChatCompletion } from "./openAiResponse.js";
import { LacLongError, createId } from "@laclong/shared";

/** Builds the Fastify server with routes and error handling. */
export async function buildApp(): Promise<FastifyInstance> {
  const app = Fastify({
    logger: true,
    genReqId: () => createId("req"),
  });

  const registry = new InMemoryModelRegistry();
  const chatService = new ChatCompletionService(registry, new MockProviderAdapter());

  await app.register(cors, { origin: true });

  app.setErrorHandler((error, request, reply) => {
    if (error instanceof ZodError) {
      return reply.status(400).send({
        error: {
          code: "invalid_request",
          message: "Request validation failed.",
          details: error.flatten(),
        },
        request_id: request.id,
      });
    }

    if (error instanceof LacLongError) {
      return reply.status(error.statusCode).send({
        error: {
          code: error.code,
          message: error.message,
        },
        request_id: request.id,
      });
    }

    request.log.error(error);

    return reply.status(500).send({
      error: {
        code: "internal_error",
        message: "Unexpected gateway error.",
      },
      request_id: request.id,
    });
  });

  app.get("/health", async () => ({
    status: "ok",
    service: "laclong-gateway",
  }));

  app.get("/v1/models", async () => ({
    object: "list",
    data: registry.listModels().map((model) => ({
      id: model.slug,
      object: "model",
      created: 0,
      owned_by: "laclong",
    })),
  }));

  app.post("/v1/chat/completions", async (request) => {
    const body = chatCompletionRequestSchema.parse(request.body);
    const response = await chatService.complete({
      requestId: request.id,
      model: body.model,
      messages: body.messages,
      stream: body.stream,
      metadata: {},
    });

    return toOpenAiChatCompletion(response);
  });

  return app;
}
