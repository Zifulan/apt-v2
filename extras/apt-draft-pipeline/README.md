# APT draft pipeline: START HERE

Drop a public statement PDF into a Google Drive folder. A few minutes later a
row appears in a Google Sheet with the title, date, place and category
suggested. You check the row and set it to **approved**. A few minutes after
that, a **draft** post with the PDF attached appears on the website under
Posts, Drafts. You open it, add the statement text as you always do, and
publish. **Nothing is ever published by the pipeline.**

```
Drive "Inbox" folder -> Gemini suggests -> Google Sheet (you check) -> website DRAFT (you publish)
```

Two parts:
1. **APT Draft Gateway**, a plugin on the website (`../apt-draft-gateway/`).
2. **This script**, which runs in your Google account (`Code.gs`).

**Public documents only** while the free Gemini tier is used. Never put
Limited Access or internal documents in the Inbox.

## Setup, part 1: the website (about 10 minutes)

1. Plugins, Add New, Upload Plugin: upload `apt-draft-gateway-1.0.0.zip`, then Activate.
2. Users, Add New: user name `apt-pipeline`, any email you read, a long
   password, and the role **APT Draft Gateway** (it exists after step 1).
3. Users, open `apt-pipeline`, scroll to **Application Passwords**, type the
   name `pipeline`, press Add. **Copy the password now**: it is shown once.

That account can only create drafts and upload a PDF. It cannot publish, edit
other posts, change settings or delete anything.

## Setup, part 2: Google (about 15 minutes)

1. Go to aistudio.google.com, open **Get API key**, create a key. Copy it.
2. Go to script.google.com, **New project**, name it `APT draft pipeline`.
3. Replace the code in the editor with the whole of `Code.gs`.
4. Project Settings (the gear): tick **Show "appsscript.json" manifest file in
   editor**. Back in the editor, open `appsscript.json` and replace it with the
   file of that name from this folder.
5. Project Settings, **Script properties**, Add:

   | Property | Value |
   |---|---|
   | `GEMINI_API_KEY` | the key from step 1 |
   | `WP_BASE_URL` | `https://aseanplusthree.asean.org` |
   | `WP_USER` | `apt-pipeline` |
   | `WP_APP_PASSWORD` | the application password from part 1 |
   | `NOTIFY_EMAIL` | optional: your email, for "ready to check" messages |
   | `MODEL` | optional: the model name to use (default `gemini-4-hydrogen`) |

6. In the editor, choose the function **setup** and press **Run**. Google asks
   for permission: Review permissions, your account, Advanced, "Go to ... (unsafe)",
   Allow. (It is your own script; the warning appears for every new script.)
7. Open the execution log: it shows the address of the new Google Sheet. In
   Drive there is now a folder **APT drafts** with Inbox, Processed and Errors.

`setup` also loads the website's categories, tests the website login, and
starts two timers (every 15 minutes). If the login test fails, the message says
what to check.

## Every day

1. Drop public PDFs into **APT drafts / Inbox**.
2. Open the sheet, tab **Drafts**. Each PDF is a row with status `review`.
   Compare the yellow columns (title, category, date, city, country, short
   name) with the **Evidence** column, which quotes the words the model relied
   on. Fix what is wrong. If **Needs review** has text, check that field first.
3. Set **Status** to `approved`. (`rejected` ignores the row.)
4. Within 15 minutes the row says `created`, with a link. On the website open
   Posts, Drafts: the draft has the title, category, meeting date as post date,
   place, and the PDF as a download block. A box **Draft pipeline notes**
   shows what was suggested and the evidence.
5. Add the statement text as usual, check, publish. Publishing keeps the
   meeting date.

Status meanings: `review` waiting for you, `approved` will be sent, `created`
done, `duplicate` this PDF already has a row or a post, `error` read the
Message column, `rejected` ignored. To retry an `error` row, fix the cause and
set it to `approved` again.

## What it does not do

- It does **not** paste the statement text (your verbatim rule stays with you).
- It does not set special tags such as `hasnocontent`, `marker`, `front`.
- It never publishes, and never edits an existing post.
- The category is a suggestion chosen from your real category list. Always look at it.

## If something goes wrong

| Problem | Likely cause and fix |
|---|---|
| `setup` says the website answered 401 or 403 | Wrong user or password, or the user does not have the role **APT Draft Gateway**. Recreate the application password. |
| 401 even with the right password | Application Passwords may be switched off by a security plugin (All-In-One Security) or the host. Allow them for this user. |
| 403 or a "blocked" page | The firewall (Sucuri) may block the request. Ask them to allow `POST /wp-json/apt-draft/v1/drafts` from Google. |
| Rows stay `approved` | The timer runs every 15 minutes. Or run `createDrafts` by hand. |
| No new row for a PDF | Run `processInbox` by hand and read the Log tab. A PDF over 18 MB is refused. |
| Gemini answers HTTP 429 | The free tier's limit. It retries; with many PDFs, add a few at a time. |
| Gemini answers HTTP 404 | The model name is wrong or retired. Set `MODEL` to a name shown in AI Studio. |
| Wrong category for a meeting | Fix the Category ID in the sheet (the **Categories** tab lists all). Tell the developer if it repeats. |

## Switching it off

Run `stopPipeline` (removes the two timers). To remove access completely,
delete the `apt-pipeline` user on the website, or delete its application
password.

## What was and was not tested

Tested: the plugin on a real WordPress (account rules, validation, duplicates,
draft-only behaviour, rate limit, dates, place, PDF block), and this script
(all steps, 34 checks) against imitations of Drive, Sheets and web requests
with a fake Gemini. See `test/`.

**Not tested** (it cannot be, outside Google): the real Google services, the
real Gemini model and its exact answers, and your website's firewall. Run the
first real PDF while you watch: setup, one PDF, check the row, approve it, check the draft.
