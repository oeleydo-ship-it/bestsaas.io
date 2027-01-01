# Blog webhook

Lets a writing tool (SoWriter, Zapier, Make, your own script) send articles to the blog.

## Connecting SoWriter

1. BestSaaS: **Admin → Blog → Webhook → Create token**. Copy the address and the token. The token is shown once.
2. SoWriter: **Publishing → Custom webhook**. Paste the address and the bearer token, choose the project and how new articles arrive, then **Save and test**.
3. The request appears under **Recent requests** in BestSaaS. A refused one shows the reason and the names of the fields received.

SoWriter sends `id`, `title`, `seo_title`, `slug`, `meta_description`, `content_markdown`, `content_html`, `target_keyword` and `status`. It sends no excerpt, category, tags or image. Its `id` is empty the first time and afterwards the `id` from our answer.

## Request

`POST /webhooks/blog` with `Authorization: Bearer <token>` and a JSON body. 60 requests a minute per address.

| Field | Also accepted as |
|---|---|
| `title` (required) | `headline`, `post_title` |
| `content` (required), HTML or Markdown | `content_html`, `html`, `body_html`, `content_markdown`, `markdown`, `body`, `content.html` … |
| `id` | `article_id`, `external_id`, `post_id`, `uuid` |
| `status`: `draft`, `published`, `scheduled` | `post_status`, `publish_status`, `state`, or `published: true` |
| `published_at` | `scheduled_at`, `scheduled_for`, `publish_at`, `publish_date` |
| `slug`, `excerpt`, `category`, `tags`, `focus_keyword` | `summary`, `description`, `categories`, `keywords`, `primary_keyword` … |
| `meta_title`, `meta_description` | `seo_title`, `seo_description`, `seo.title`, `seo.description` |
| `featured_image` (https address, or `{url, alt}`) | `featured_image_url`, `cover_image`, `image_url`, `thumbnail` … |
| `faq`: list of `{question, answer}` | `faqs`, `faq_schema` |

The article may sit inside `data`, `article`, `post`, `payload` or `record`. An empty body, `test: true` or an event named "test", "ping" or "verify" only checks the connection. `GET` with the token does too.

## Rules

- Without a clear status the article is a draft. A publication date in the future schedules it (`blog:tick` publishes it).
- The same `id` updates the article; without an id, the same slug or title does. The web address does not change on an update.
- The `id` from our answer is also accepted, if the slug or title still matches that post.
- Without an excerpt the meta description is used. An excerpt written in the blog admin is kept.
- A live article is changed only by a request that may publish. Otherwise the answer is 409 and nothing changes.
- An article deleted in BestSaaS is added again when it is sent again.
- HTML is cleaned: scripts, forms, embeds and unsafe links are removed. Images keep pointing to the address the sender gave.
- `canonical_url` and `noindex` are ignored, so that a sender cannot take a page out of search results.

## Answers

201 added, 200 updated or connected, 400 not JSON, 401 wrong token or switched off, 409 live article left alone, 422 with the reason, 429 too many requests. The body is `{success, message}`, plus `id`, `status`, `url` and `edit_url` for a saved article. SoWriter shows the article as draft or published according to this `status`. With "Always save as draft" on, an article sent as published is answered with `status: draft` and a message that says why.

Only a hash of the token is stored. The request log keeps titles, reasons and field names of the last 200 requests, not the articles.
