import { describe, expect, it } from "vitest";
import { buildApp } from "../src/server/app.js";

describe("gateway HTTP API", () => {
  it("returns health status", async () => {
    const app = await buildApp();
    const response = await app.inject({ method: "GET", url: "/health" });

    expect(response.statusCode).toBe(200);
    expect(response.json()).toMatchObject({ status: "ok", service: "laclong-gateway" });
  });

  it("lists OpenAI-compatible models", async () => {
    const app = await buildApp();
    const response = await app.inject({ method: "GET", url: "/v1/models" });

    expect(response.statusCode).toBe(200);
    expect(response.json().data[0]).toMatchObject({ id: "laclong-mock", object: "model" });
  });

  it("returns a mock chat completion", async () => {
    const app = await buildApp();
    const response = await app.inject({
      method: "POST",
      url: "/v1/chat/completions",
      payload: {
        model: "laclong-mock",
        messages: [{ role: "user", content: "Hello" }],
      },
    });

    expect(response.statusCode).toBe(200);
    expect(response.json()).toMatchObject({
      object: "chat.completion",
      model: "laclong-mock",
      choices: [{ message: { role: "assistant", content: "Hello from LacLong." } }],
    });
  });

  it("rejects invalid chat completion requests", async () => {
    const app = await buildApp();
    const response = await app.inject({
      method: "POST",
      url: "/v1/chat/completions",
      payload: { model: "", messages: [] },
    });

    expect(response.statusCode).toBe(400);
    expect(response.json().error.code).toBe("invalid_request");
  });
});
