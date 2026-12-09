**What and why**

<!-- What does this change, and which issue does it close? -->

**How it was tested**

<!-- Tests added or updated, and what you checked by hand. -->

**Checklist**

- [ ] `scripts/check.sh` passes (and `scripts/check.sh --all --php81 --smoke` if you touched PHP or the admin screens)
- [ ] Tests added or updated
- [ ] `CHANGELOG.md` has a line under `## [Unreleased]` if a site owner would notice the change
- [ ] Translations (`.pot`) regenerated if user-facing strings changed
- [ ] No new outbound call or external host (or added to `scripts/privacy-selftest.php` with its reason and to the readme External services section)
