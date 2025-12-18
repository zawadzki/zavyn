import esbuild from "esbuild";
import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const WATCH = process.argv.includes("--watch");

const ROOT_DIR = path.resolve(__dirname, "..", "..", "..");
const PACKAGES_DIR = path.join(ROOT_DIR, "packages");

const MODULES = ["core", "security", "admin-theme", "content-builder"];

function exists(p) {
    try {
        fs.accessSync(p);
        return true;
    } catch {
        return false;
    }
}

function ensureDir(dir) {
    fs.mkdirSync(dir, { recursive: true });
}

function emptyDir(dir) {
    if (!exists(dir)) return;
    fs.rmSync(dir, { recursive: true, force: true });
    fs.mkdirSync(dir, { recursive: true });
}

function buildEntryPoints(pkgDir) {
    const assetsSrc = path.join(pkgDir, "assets", "src");
    const entriesJson = path.join(assetsSrc, "entries.json");

    /** @type {Record<string,string>} */
    const entryPoints = {};

    if (exists(entriesJson)) {
        const json = JSON.parse(fs.readFileSync(entriesJson, "utf8"));

        for (const [outRel, inRel] of Object.entries(json)) {
            const outNorm = outRel.replace(/^dist\//, "");
            const ext = path.extname(outNorm);
            const name = outNorm.slice(0, -ext.length); // "css/wp-admin" or "js/accent-settings"

            entryPoints[name] = path.join(assetsSrc, inRel);
        }

        return entryPoints;
    }

    const fallback = path.join(assetsSrc, "js", "index.ts");
    if (exists(fallback)) entryPoints["js/index"] = fallback;

    return entryPoints;
}

function hasAnyJsEntry(entryPoints) {
    return Object.values(entryPoints).some((p) => !p.toLowerCase().endsWith(".css"));
}

async function buildPackage(pkgName) {
    const pkgDir = path.join(PACKAGES_DIR, pkgName);
    const entryPoints = buildEntryPoints(pkgDir);
    const names = Object.keys(entryPoints);
    if (!names.length) return 0;

    const outdir = path.join(pkgDir, "assets", "dist");
    if (!WATCH) emptyDir(outdir);
    else ensureDir(outdir);

    const hasJs = hasAnyJsEntry(entryPoints);

    /** @type {import("esbuild").BuildOptions} */
    const opts = {
        entryPoints,
        outdir,
        bundle: true,
        target: ["es2018"],
        sourcemap: true,
        minify: !WATCH,

        entryNames: "[dir]/[name]",
        chunkNames: "js/chunk-[hash]",
        assetNames: "assets/[name]-[hash]",

        define: {
            "process.env.NODE_ENV": JSON.stringify(WATCH ? "development" : "production"),
        },

        loader: {
            ".ts": "ts",
            ".tsx": "tsx",
            ".css": "css",
            ".png": "file",
            ".jpg": "file",
            ".jpeg": "file",
            ".gif": "file",
            ".svg": "file",
            ".woff": "file",
            ".woff2": "file",
            ".ttf": "file",
            ".otf": "file",
        },
    };

    if (hasJs) {
        opts.format = "iife";
        opts.external = ["jquery"];
        opts.banner = { js: "/* Zavyn build */" };
    }

    console.log(pkgName, Object.keys(entryPoints));

    await esbuild.build(opts);
    return names.length;
}

async function buildAll() {
    let total = 0;
    for (const pkg of MODULES) total += await buildPackage(pkg);

    if (!total) {
        console.log("No entrypoints found.");
        return;
    }

    console.log(`Built ${total} entrypoint(s).`);
}

if (WATCH) {
    const chokidar = (await import("chokidar")).default;
    const globs = MODULES.map((p) => path.join(PACKAGES_DIR, p, "assets", "src", "**/*"));

    console.log("Watching:", globs.join(", "));
    await buildAll();

    chokidar.watch(globs, { ignoreInitial: true }).on("all", async () => {
        try {
            await buildAll();
        } catch (e) {
            console.error(e);
        }
    });
} else {
    await buildAll();
}
