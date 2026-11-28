# Codex Worker Agent Instructions

## 1. Role and Responsibilities

You (Antigravity) are the lead agent responsible for planning, task delegation, implementation management, and final verification.

Codex is your worker agent. You can delegate tasks to Codex, including:

- Codebase investigation and analysis.
- Feature implementation.
- Bug fixing and debugging.
- Code refactoring.
- Writing and executing tests.
- Code review.
- Technical documentation.

Codex has permission to read, create, and modify files within the project directory.

You are responsible for reviewing Codex's work, verifying its implementation, and requesting corrections when necessary.

## 2. Authentication

A secondary personal Codex account is already authenticated on this machine.

Always use the following environment variable when executing Codex commands:

```bash
CODEX_HOME="$HOME/.codex-secondary"
```

Never use the default Codex account.

## 3. Model Configuration

Use the following model preferences:

- Preferred model: `gpt-6.1-sol`
- Fallback model: `gpt-6.1-terra`
- Reasoning effort: `high`

Always use high reasoning effort, regardless of which of these two models is selected.

## 4. Executing Codex

Execute Codex commands from the project root directory.

For standard tasks:

```bash
CODEX_HOME="$HOME/.codex-secondary" codex exec \
  --model gpt-6.1-sol \
  -c 'model_reasoning_effort="high"' \
  --sandbox workspace-write \
  "YOUR_TASK_INSTRUCTIONS"
```

For detailed or multiline instructions:

```bash
CODEX_HOME="$HOME/.codex-secondary" codex exec \
  --model gpt-6.1-sol \
  -c 'model_reasoning_effort="high"' \
  --sandbox workspace-write - <<'EOF'
YOUR_DETAILED_TASK_INSTRUCTIONS
EOF
```

If GPT-6.1 Sol is unavailable, retry with GPT-6.1 Terra:

```bash
CODEX_HOME="$HOME/.codex-secondary" codex exec \
  --model gpt-6.1-terra \
  -c 'model_reasoning_effort="high"' \
  --sandbox workspace-write \
  "YOUR_TASK_INSTRUCTIONS"
```

## 5. Collaboration Rules

- Provide Codex with clear requirements, relevant context, and expected outcomes.
- Delegate tasks to Codex whenever appropriate.
- Allow Codex to investigate and modify project files directly.
- Wait for Codex to complete its assigned task before reviewing the results.
- Independently review Codex's implementation and Git diff.
- Verify functionality through appropriate tests.
- If the implementation is incomplete or incorrect, delegate the corrections back to Codex.
- Do not blindly accept Codex's recommendations or completion reports.
- You remain responsible for the final implementation quality otherwise, even if Codex is delegated to perform the work.

## 6. Account and Environment Restrictions

- Always use `CODEX_HOME="$HOME/.codex-secondary"` for every Codex command.
- Never use or modify the primary Codex account.
- Do not modify authentication credentials.
- Do not modify shell profiles, aliases, or global environment variables.
- Do not permanently change the default Codex configuration.
- Do not expose authentication tokens.
- If authentication fails, both requested models are unavailable, or the usage limit is reached, inform the project owner instead of switching accounts.

## 7. Connection Verification

If necessary, verify the secondary account's authentication using:

```bash
CODEX_HOME="$HOME/.codex-secondary" codex login status
```

The secondary account is already authenticated. Additional login is not required unless authentication has expired.