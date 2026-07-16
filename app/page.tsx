const features = [
  {
    title: "Template engine",
    description:
      "Token-based templates turn structured data into unique pages with built-in validation and safeguards.",
  },
  {
    title: "Bulk generation queue",
    description:
      "Generate thousands of pages in the background with audit logging, retries, and progress tracking.",
  },
  {
    title: "SEO essentials",
    description:
      "Canonical tags, JSON-LD schema, sitemaps, internal linking, and duplicate detection out of the box.",
  },
];

export default function HomePage() {
  return (
    <main>
      <section className="hero">
        <div className="container">
          <nav className="nav" aria-label="Primary">
            <div className="logo">
              <span className="logo-mark" aria-hidden="true" />
              <span>InsightAI</span>
            </div>
            <div className="nav-links">
              <a href="#features">Features</a>
              <a href="https://github.com/devproai27/pseo">GitHub</a>
            </div>
          </nav>

          <div className="hero-grid">
            <div>
              <div className="eyebrow">
                <span className="eyebrow-dot" aria-hidden="true" />
                Programmatic SEO platform
              </div>
              <h1>Scale search traffic with AI-powered page generation</h1>
              <p className="lead">
                InsightAI helps you launch high-quality programmatic SEO sites on
                Vercel and WordPress — from keyword planning to bulk page
                generation, validation, and deployment.
              </p>
              <div className="actions">
                <a className="button button-primary" href="#features">
                  Explore features
                </a>
                <a
                  className="button button-secondary"
                  href="https://github.com/devproai27/pseo"
                >
                  View on GitHub
                </a>
              </div>
            </div>

            <aside className="preview-card" aria-label="Dashboard preview">
              <div className="preview-top" aria-hidden="true">
                <span className="preview-dot" />
                <span className="preview-dot" />
                <span className="preview-dot" />
              </div>
              <div className="preview-body">
                <div className="metric-row">
                  <div className="metric">
                    <div className="metric-label">Pages generated</div>
                    <div className="metric-value">12,480</div>
                  </div>
                  <div className="metric">
                    <div className="metric-label">Indexed</div>
                    <div className="metric-value">9,214</div>
                  </div>
                  <div className="metric">
                    <div className="metric-label">Avg. position</div>
                    <div className="metric-value">14.2</div>
                  </div>
                </div>
                <div className="chart" aria-hidden="true" />
              </div>
            </aside>
          </div>
        </div>
      </section>

      <section className="features" id="features">
        <div className="container">
          <h2 className="section-title">Built for production pSEO</h2>
          <div className="feature-grid">
            {features.map((feature) => (
              <article className="feature-card" key={feature.title}>
                <h3>{feature.title}</h3>
                <p>{feature.description}</p>
              </article>
            ))}
          </div>
        </div>
      </section>

      <footer className="footer">
        <div className="container">
          <p>InsightAI — programmatic SEO toolkit for Vercel and WordPress.</p>
        </div>
      </footer>
    </main>
  );
}
