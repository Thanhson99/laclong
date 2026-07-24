# Session Health Check

Level 1 checks account directories and expected Codex storage.

Level 2 runs `codex login status` when real Codex CLI support is added.

Level 3 runs an optional smoke prompt that must reply exactly `LACLONG_OK`. Level 3 is not part of scheduled checks by default because it may consume quota.
