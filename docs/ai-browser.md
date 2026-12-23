# Browser access for AI agents

The repository provides a Playwright MCP server named `nurschool-browser` for
browser inspection, screenshots and UI checks. Any agent with a compatible MCP
client can register the same stdio command. Clients discover project configuration
through different files.

| Client | Repository configuration |
| --- | --- |
| Claude Code and clients supporting project `mcpServers` configuration | `.mcp.json` |
| Cursor | `.cursor/mcp.json` |
| VS Code editor-managed MCP tools, including supported Copilot sessions | `.vscode/mcp.json` |
| Codex CLI and VS Code extension | `.codex/config.toml` |

Codex, Cursor and VS Code configurations describe the same Firefox server. Keep
their command and arguments aligned when changing the browser configuration.
The root `.mcp.json` currently contains an empty `mcpServers` object. For clients
using that format, copy the `nurschool-browser` entry from `.cursor/mcp.json` into
the client's supported configuration file.
Availability still depends on the client exposing MCP tools to its selected agent.

## Runtime requirements

Install Node.js 22.13 or later with npm on the machine running the MCP client.
The `node` and `npx` commands must be available on that client's `PATH`. This uses
the frontend runtime requirement already declared in `package.json`.

With NVM, select the supported Node version before starting the editor. If an
editor started from the desktop cannot find `npx`, close it and start it from the
configured terminal. For remote VS Code or Dev Container sessions, install the
runtime in the environment where the MCP server runs.

The shared server executes this command, using stdio transport:

```sh
npx -y @playwright/mcp@latest --headless --isolated --browser firefox
```

The first launch needs access to the npm registry. The configuration follows the
latest published Playwright MCP version. To diagnose startup, run the command with
`--help` and inspect the client's MCP server output. If the Playwright Firefox build or system
dependencies are missing, use the browser installation tool provided by Playwright
MCP and follow its reported dependency instructions for the local operating system.

The server uses the Firefox build distributed by Playwright, installed separately
from a developer's regular Firefox. Install it with `npx -y playwright install firefox`.
System libraries may still require administrator installation on a new host.

The browser runs headlessly and supports screenshots for visual review. Its
isolated profile does not persist browser state between server sessions. The
configuration contains no credentials, personal paths or changes to client
approval settings.

## Start a review

1. Run `make start` from the repository root and verify that Nginx is available at
   `http://localhost:8081/login`.
2. Open the repository in the MCP client. Trust the project and approve the server
   when that client prompts. Codex loads project configuration for trusted projects.
3. Reload or restart the agent session so it discovers `nurschool-browser`. In VS
   Code, use `Developer: Reload Window` if the server is absent after configuration
   changes. VS Code's editor-managed server and Codex's server use their respective
   files in the table above.
4. Ask the agent to open `http://localhost:8081/login`, take screenshots, inspect
   the Identity pages and report layout, navigation or loading problems.

Run the MCP client on the same host as the local application, or provide an app
URL reachable from the environment running its browser. In a separate container
or remote host, `localhost` refers to that environment.

Existing personal MCP configurations remain independent. Select the repository
server `nurschool-browser` when another globally configured Playwright server is
also available.

## References

- [Playwright MCP configuration](https://github.com/microsoft/playwright-mcp).
- [Codex project configuration](https://learn.chatgpt.com/docs/config-file/config-basic).
- [VS Code MCP configuration](https://code.visualstudio.com/docs/agents/reference/mcp-configuration).
