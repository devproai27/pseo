# pseo

Programmatic SEO toolkit with a Next.js web app (deployed on Vercel) and a WordPress plugin for bulk page generation.

## Web app (Vercel)

The `app/` directory contains a Next.js 15 site for [insightai-seven.vercel.app](https://insightai-seven.vercel.app).

```bash
npm install
npm run dev
```

Build for production:

```bash
npm run build
npm start
```

## Connect Vercel with Cursor

Pushing code to GitHub does **not** deploy to Vercel until the Vercel project is linked to this repo. Use one of these options:

### Option A — Vercel MCP in Cursor (recommended)

1. Open **Cursor Settings → MCP** (or use the repo config in `.cursor/mcp.json`).
2. Add the Vercel MCP server:
   ```json
   {
     "mcpServers": {
       "vercel": {
         "url": "https://mcp.vercel.com"
       }
     }
   }
   ```
3. Click **Needs login** and sign in with your Vercel account.
4. In Cursor chat, ask the agent to inspect deployments, logs, or redeploy the project.

You can also install the [Vercel Cursor plugin](https://cursor.com/marketplace/vercel) for `/deploy` and deployment troubleshooting.

### Option B — Link GitHub in Vercel dashboard

1. Go to [vercel.com/new](https://vercel.com/new).
2. **Import** `devproai27/pseo` from GitHub.
3. Set **Production Branch** to `main`.
4. Confirm these build settings:
   - **Framework Preset:** Next.js
   - **Root Directory:** *(leave blank — app is at repo root)*
   - **Build Command:** `npm run build`
5. Deploy. Future pushes to `main` auto-deploy.

### If you still see 404

- Open **Vercel → Project → Deployments** and confirm the latest `main` deploy is **Ready**.
- Check **Settings → General → Build & Development Settings** — Framework must be **Next.js**, not "Other".
- Redeploy without cache after fixing settings.

## WordPress plugin

See `wp-programmatic-seo/` for the production-grade WordPress programmatic SEO plugin.
