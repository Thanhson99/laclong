import { z } from "zod";

export const accountCodeParamsSchema = z.object({
  accountCode: z.string().regex(/^[A-Z0-9-]+$/),
});

export const accountLoginRequestSchema = z.object({
  mode: z.enum(["manual", "stored_credential"]).default("manual"),
  credential: z
    .object({
      username: z.string().min(1),
      password: z.string().min(1),
    })
    .optional(),
}).superRefine((value, context) => {
  if (value.mode === "stored_credential" && !value.credential) {
    context.addIssue({
      code: z.ZodIssueCode.custom,
      path: ["credential"],
      message: "Credential is required for stored credential login.",
    });
  }
});

export const emptyAccountActionSchema = z.object({}).passthrough();
