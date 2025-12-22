<p align="center">
  <a href="https://zawdam.dev/">
    <img alt="zawdam.dev" src="https://zawdam.dev/images/logo.svg?ver=1.0" height="100">
  </a>
</p>
<h1 align="center" style="margin-top:0;padding-top:0;display:block;">zavyn</h1>

# Introduction

**zavyn** is a modular WordPress framework designed for **clean architecture**, **predictable behavior**, and  **administration**.

It provides a structured foundation for building and maintaining WordPress projects by separating concerns into clearly defined modules, while remaining fully compatible with both **Bedrock (Roots)** and **vanilla WordPress** installations.

At its core, it introduces:
- A lightweight kernel that manages module lifecycle and dependencies
- Opinionated defaults for security, admin UX, and configuration
- A modular system that works with both **MU plugins** and standard plugins
- Zero runtime dependency on Composer for production installs

The suite is distributed as a single bundle but internally remains fully modular — each component can evolve independently while sharing a common core.

---
## Module System

Zavyn is built around a **kernel-driven module system** that provides explicit control over how functionality is registered, loaded, and composed.

Each module is a self-contained unit that:
- Declares what it **provides**
- Declares what it **requires**
- Registers itself through a manifest
- Is loaded deterministically by the kernel

Modules can live in:
- **MU plugins** (always-on, infrastructure-level)
- **Standard plugins** (optional, feature-level)

---
### Manifests

Modules are discovered via `zavyn.manifest.php` files.

A manifest defines:
- Module identifier
- Module class
- Dependencies on other modules
- Optional tags and metadata

This allows to:
- Resolve load order
- Disable incompatible modules safely
- Provide a clear runtime view of the system state

---
### Kernel Responsibilities

The kernel is responsible for:
- Discovering manifests
- Resolving module dependencies
- Booting modules in a predictable order
- Exposing lifecycle hooks for debugging and inspection

Kernel runs early and does not depend on WordPress-specific globals beyond what is required for integration.

---
### Module Lifecycle

At runtime, a module typically:
1. Is discovered via its manifest
2. Has its dependencies resolved
3. Registers hooks, services or settings
4. Exposes features to WordPress

Modules are **explicitly enabled** by the kernel — nothing executes implicitly.

---
### Why This Matters

This system avoids common WordPress problems such as:
- Hidden side effects during plugin load
- Unclear load order and race conditions
- Tight coupling between unrelated features

Instead, it provides:
- Predictable execution
- Clear boundaries
- Easier debugging
- Safer long-term maintenance

---
## Installation & Verification

Zavyn releases are distributed as **self-contained ZIP bundles** and are **cryptographically signed** to ensure integrity and authenticity.

This works with:
- **Bedrock (Roots)**
- **Vanilla WordPress**
- Composer and non-Composer setups

---
### Verify Before Installing

Verification ensures the release has not been tampered with and was published by the maintainer.

#### Requirements

- `minisign`
- `sha256sum`

On macOS (Homebrew):

```bash
brew install minisign
```

On Linux:

```bash
sudo pacman -S minisign        # Arch
sudo apt install minisign      # Debian / Ubuntu
```

---
### Step 1: Download Release Files

From the GitHub **Releases** page, download the following files:

- `zavyn-bundle-X.Y.Z.zip`

- `zavyn-bundle-X.Y.Z.SHA256SUMS`

- `zavyn-bundle-X.Y.Z.SHA256SUMS.minisig`

- `minisign.pub`


> Replace `X.Y.Z` with the current release version.

---
### Step 2: Verify the Signature

Verify that the checksum file was signed using the Zavyn release key:

`minisign -Vm zavyn-bundle-X.Y.Z.SHA256SUMS -p minisign.pub`

Expected output:

`Signature and comment signature verified`

If verification fails, **do not install** the bundle.

---
### Step 3: Verify the Checksum

Confirm the ZIP archive matches the published checksum:

`sha256sum -c zavyn-bundle-X.Y.Z.SHA256SUMS`

Expected output:

`zavyn-bundle-X.Y.Z.zip: OK`

---
### Step 4: Install

Unzip the bundle and copy its contents into your WordPress installation:

`unzip zavyn-bundle-X.Y.Z.zip cp -R wp-content/* /path/to/your/wordpress/wp-content/`

This installs:

- Zavyn Core (MU plugin)

- Zavyn Admin Theme (MU plugin)

- Zavyn Security (MU plugin)

- Zavyn Content Builder (standard plugin)


No additional setup is required.

---
## Trust & Integrity

Releases are signed using **minisign**.

The public verification key is provided as `minisign.pub` and should be treated as the **root of trust**.

You may optionally inspect the key:

`minisign -p minisign.pub -V`

Always verify releases obtained from mirrors or third-party sources.

---
## Notes

- The ZIP bundle is **self-contained**

- No Composer dependencies are required on the target system

- Works in production and development environments

- Safe to install alongside existing plugins
