import { execFileSync } from "node:child_process";
import { resolve } from "node:path";
import {
  copyFileSync,
  existsSync,
  mkdirSync,
  readdirSync,
  readFileSync,
  rmSync,
  writeFileSync,
} from "node:fs";
import { zipSync } from "fflate";

process.chdir(resolve(import.meta.dirname, ".."));
const read = (file) => readFileSync(file, "utf8");
const { version } = JSON.parse(read("package.json"));
const { classmap } = JSON.parse(read("composer.json")).autoload;
const date = version
  .split(".")
  .map((part) => part.padStart(2, "0"))
  .join("-");
const revision =
  process.env.GITHUB_SHA ||
  (existsSync(".git")
    ? execFileSync("git", ["rev-parse", "HEAD"], { encoding: "utf8" }).trim()
    : "");
const stamp = revision ? `${date} (${revision.slice(0, 7)})` : date;
const sketches = ["flower", "spiral", "star"];
const site = "dist/site";

const escape = (text) =>
  text
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;");
function render(template, values) {
  return template.replace(/\{\{(\w+)\}\}/g, (_, key) => {
    if (!Object.hasOwn(values, key))
      throw new Error(`Unknown template field: ${key}`);
    return values[key];
  });
}

const locales = new Map();
const keys = (object) => Object.keys(object).sort().join(",");
const required = keys(JSON.parse(read("lang/en.json")));
for (const file of readdirSync("lang")
  .filter((file) => file.endsWith(".json"))
  .sort()) {
  const locale = file.slice(0, -5);
  const texts = JSON.parse(read(`lang/${file}`));
  if (
    Intl.getCanonicalLocales(locale)[0] !== locale ||
    keys(texts) !== required ||
    Object.values(texts).some(
      (value) => typeof value !== "string" || !value.trim(),
    )
  ) {
    throw new Error(`Invalid locale or incomplete translation: ${file}`);
  }
  locales.set(
    locale,
    Object.fromEntries(
      Object.entries(texts).map(([key, text]) => [key, escape(text)]),
    ),
  );
}

const files = [
  ...classmap,
  "src/utils.php",
  "sample.php",
  "bin/logo.php",
  "composer.json",
  "composer.lock",
  "README.md",
  "LICENSE",
  "CHANGELOG.md",
  "CONTRIBUTING.md",
  "PRIVACY.md",
  "SECURITY.md",
  "SUPPORT.md",
  ...sketches.map((id) => `examples/${id}.logo`),
];
const archive = zipSync(
  Object.fromEntries(files.map((file) => [file, readFileSync(file)])),
  {
    mtime: new Date(`${date}T00:00:00`),
  },
);
rmSync(site, { recursive: true, force: true });
mkdirSync(`${site}/examples`, { recursive: true });
writeFileSync("dist/php-logo-interpreter.zip", archive);
copyFileSync(
  "dist/php-logo-interpreter.zip",
  `${site}/php-logo-interpreter.zip`,
);
for (const file of ["style.css", "app.js"])
  copyFileSync(`docs/${file}`, `${site}/${file}`);

// Render the examples with the same interpreter shipped in the download.
for (const id of sketches) {
  const file = `examples/${id}.logo`;
  const png = execFileSync("php", ["bin/logo.php", file]);
  writeFileSync(`${site}/examples/${id}.png`, png);
  copyFileSync(file, `${site}/${file}`);
}

// Published address and optional third-party scripts for the tutorial, set in docs/site.json.
const { url, analytics, adsense } = JSON.parse(read("docs/site.json"));
const home = URL.canParse(url) ? new URL(url) : undefined;
if (
  home?.protocol !== "https:" ||
  !home.pathname.endsWith("/") ||
  home.search ||
  home.hash
) {
  throw new Error("docs/site.json: url must be an https URL ending with /");
}
if (
  typeof analytics?.enabled !== "boolean" ||
  typeof adsense?.enabled !== "boolean"
) {
  throw new Error("docs/site.json: set each `enabled` to true or false");
}
const tags = [];
if (analytics.enabled) {
  // Google Analytics for doctorlai.github.io. Other sites can load the same Google tag with
  //   <script async src="https://doctorlai.github.io/ga.js"></script>
  const src = new URL(analytics.src);
  if (src.protocol !== "https:") {
    throw new Error("docs/site.json: analytics.src must be an https URL");
  }
  tags.push(`<script async src="${escape(src.href)}"></script>`);
}
if (adsense.enabled) {
  if (!/^ca-pub-\d+$/.test(adsense.client)) {
    throw new Error(`docs/site.json: invalid AdSense client ${adsense.client}`);
  }
  tags.push(
    `<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=${adsense.client}" crossorigin="anonymous"></script>`,
  );
}

const page = read("docs/index.html");
const sketch = read("docs/sketch.html");
const filename = (locale) =>
  locale === "en" ? "index.html" : `${locale}.html`;
const address = (locale) =>
  new URL(locale === "en" ? "" : filename(locale), home).href;
// Search engines find each translation through these links, not the language menu.
const alternates = [...locales.keys(), "x-default"].map(
  (tag) =>
    `<link rel="alternate" hreflang="${tag}" href="${escape(address(tag === "x-default" ? "en" : tag))}" />`,
);
for (const [locale, texts] of locales) {
  const options = Array.from(
    locales,
    ([tag, translation]) =>
      `<option lang="${tag}" value="${filename(tag)}"${tag === locale ? " selected" : ""}>${translation.name}</option>`,
  );
  const panels = sketches.map((id) =>
    render(sketch, {
      ...texts,
      id,
      label: texts[id],
      tip: texts[`${id}Tip`],
      program: escape(read(`examples/${id}.logo`).trimEnd()),
    }),
  );
  const html = render(page, {
    ...texts,
    locale,
    direction: ["ar", "fa", "ur"].includes(locale) ? "rtl" : "ltr",
    stamp: escape(stamp),
    canonical: escape(address(locale)),
    alternates: alternates.join("\n    "),
    image: escape(new URL("examples/flower.png", home).href),
    options: options.join("\n"),
    panels: panels.join("\n"),
    tags: tags.join("\n    "),
  });
  writeFileSync(`${site}/${filename(locale)}`, html);
}
const pages = Array.from(
  locales.keys(),
  (locale) => `  <url><loc>${escape(address(locale))}</loc></url>\n`,
);
writeFileSync(
  `${site}/sitemap.xml`,
  `<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
${pages.join("")}</urlset>
`,
);
console.log(
  `Built dist/php-logo-interpreter.zip and ${site} (${locales.size} languages, ${stamp}).`,
);
