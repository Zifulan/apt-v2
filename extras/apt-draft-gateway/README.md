# APT Draft Gateway

A small plugin that lets one approved tool (the APT draft pipeline) create
**draft** statement posts with their PDF attached. It can only create drafts.

- Adds the role **APT Draft Gateway**: read, create its own posts (drafts only),
  upload files. No publishing, no editing of others' posts, no settings, no deletion.
- Only an account with that role can use it. An administrator's password is refused.
- `POST /wp-json/apt-draft/v1/drafts` (multipart: `meta` as JSON text, `pdf` as a file).
  `GET /wp-json/apt-draft/v1/health` checks the login.
- Checks everything it receives: a real PDF (not over 20 MB), a title, an existing
  category, a real date, no duplicate PDF (by fingerprint), at most 40 drafts an hour.
- Always creates a draft, even if asked for another status. The post date is the
  meeting date at noon, and stays when the post is published.
- Sets the category, the `SM_` short-name tag, the place (Locations) and the PDF block,
  like an editor would. No preview images are made for the PDF (saves server time).
- Adds a read-only box **Draft pipeline notes** on the draft's edit screen.

Setup and daily use: see `../apt-draft-pipeline/README.md`.

To switch it off: deactivate the plugin, or delete the `apt-pipeline` user.
Deactivating leaves the role and any drafts in place.
