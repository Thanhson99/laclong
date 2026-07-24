import { z } from "zod";

export const chatCompletionRequestSchema = z.object({
  model: z.string().min(1),
  messages: z
    .array(
      z.object({
        role: z.enum(["system", "user", "assistant"]),
        content: z.string().min(1),
      }),
    )
    .min(1),
  stream: z.boolean().optional().default(false),
});

export type ChatCompletionRequestBody = z.infer<typeof chatCompletionRequestSchema>;
