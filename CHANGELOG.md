# Changelog

Release log for Callspan, newest first: what changed on the platform and what each
deploy needed. It follows the [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
format and the project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

This log starts at 1.0.0. Work from the 0.x releases is recorded in the commit history.

## [1.1.0] - 2026-09-25

This release closes several ways a customer could get credit without paying for it,
read another customer's data, or take over another customer's phone line. It also
starts billing two things that were never billed. **Read the next section before
deploying, and do the deploy notes the same day.**

It also lets a campaign show and choose its AI agent, lets a stuck telephony reset
finish, and fixes Plivo setup when the site name has a space in it.

### Billing changes

- **Twilio SMS are charged, for the first time.** An SMS is charged when its delivery
  receipt arrives, and messages sent through Twilio never asked for a receipt, so on
  Twilio no SMS was ever charged, AI replies included. From this release every SMS is
  charged at the SMS rate, per segment. Check SMS prices before deploying. Plivo was
  already charged and sees no change.
- **Monthly number rental is charged, for the first time.** The monthly charge stopped
  with an error whenever a number was assigned, so after the month a number was bought
  nobody was charged for it again. From the next 1st of the month, each customer is
  charged each number's monthly cost, as always intended, and a customer who cannot pay
  loses the number. **Tell customers before the 1st.**

### Security

- **A top-up is credited only when the payment gateway says it was paid, in full.**
  With Razorpay, one small payment could complete any number of other pending top-ups,
  of any size. With PayPal, a payment for one top-up could complete a larger one. And a
  payment notification was accepted without being verified whenever its gateway's
  webhook secret was not set. All of these are closed. **Payment notifications are now
  refused unless their secret is set** (deploy note 4).
- **KYC identity documents are visible to admins only.** Any signed-in user could
  download another user's passport scan, selfie or business registration, and mark
  documents as approved.
- **Each customer's AI-agent data is their own.** Any signed-in user could list, read and
  export every customer's AI-agent calls and transcripts, read, change or delete every
  customer's knowledge bases, and move another customer's number onto their own agent,
  taking over that customer's inbound line.
- **"Import from URL" fetches public web pages only.** It fetched any address it was
  given, including the server's own network and the cloud provider's metadata address,
  which holds the server's credentials.
- **Password-reset links can no longer be pointed at another site.** A forgot-password
  request for someone else's email address could make the link in their email point at a
  site of the requester's choosing, with a working reset code in it. The app now answers
  only to the domain in `APP_URL` and its `www.` twin (deploy note 5).
- **One copy of `.env` is kept instead of thirty.** The daily copy in
  `storage/backups/env/` stays, because it is how an emptied `.env` is restored with its
  encryption key, but only the newest is kept, an older copy made under a different key is
  cut down to that key alone, and `ENV_BACKUPS=false` keeps none at all.

### Added

- **A campaign shows, and lets you choose, the AI agent that takes its calls.** A
  campaign used to get whichever agent answered on the number it calls from, without the
  screen saying so, and the match could fail over nothing more than a missing `+`,
  leaving the campaign without its agent. The agent is now filled in from the number and
  can be changed. Numbers are compared by their digits, so `+15551234567` and
  `+1 555 123 4567` are the same number; one saved without its country code is still not
  matched, and the screen now says so.
- **"Reset telephony" can end the work that blocks it.** A reset is refused while a call
  is in progress or a campaign is dialling, and a call whose last status update never
  arrived could block it for good. A new checkbox beside the confirmation (or
  `--end-work-in-flight` on `php artisan telephony:reset`) hangs up the calls still in
  progress, pauses running campaigns and returns scheduled ones to draft, then resets.
  The reset itself is exactly as destructive as before.

### Fixed

- **Razorpay webhooks credit the top-up they paid for.** They never found it before, so
  a buyer who closed the tab after paying was not credited.
- **A top-up in another currency is refused when the exchange rate cannot be fetched**,
  instead of crediting the unconverted figure: 5,000 rupees became 5,000 dollars of
  credit.
- **The AI-agent calls CSV export works.** It always failed with an error.
- **Plivo setup works when the site name has a space in it.** Verifying Plivo
  credentials failed with "Invalid Application name" whenever `APP_NAME` contained a
  space, so inbound calls and SMS could not be set up. If that happened, click **Verify**
  again under **Admin → Telephony Settings** after deploying. Credentials that already
  verified are not affected.
- **An AI-agent campaign can be launched without a message or an audio file.** The agent
  does the talking, but launching still demanded a script that would never be played.
  The campaign form now says that the agent speaks instead.
- **Applying a campaign template always selects a campaign type.** A template saved
  without one left both options unselected, and the campaign would not save until one
  was picked.

### Changed

- **A customer can give an AI agent only a phone number they own**, and the number list
  on the agent page shows only theirs (an admin still sees every number). An agent that
  already has a number keeps it.
- **Knowledge bases belong to their creator.** The migration gives each existing one to
  the owner of an AI agent that uses it. One that no agent uses has no owner to give it
  to, so only admins see it; if a customer misses one, that is where it is.
- **System Configuration** has a field for the Stripe webhook signing secret, and the
  webhook secret fields for Razorpay, PayPal and Flutterwave are no longer marked
  optional.

### Deploy notes

Back up files and the database first, then deploy the new code. `.env`, uploads, logs
and data are not touched.

1. **Run migrations**: `php artisan migrate`. This adds the owner column to knowledge
   bases, gives existing ones their owners, and loads any missing interface wording.
2. **Clear cached configuration**: `php artisan config:clear`.
3. **Restart queue workers**: `php artisan queue:restart` (or `pm2 restart all`).
4. **Set the webhook secret for every payment gateway in use**, under **Admin → System
   Configuration**: the Stripe webhook signing secret, the Razorpay webhook secret, the
   PayPal webhook ID or the Flutterwave secret hash. Until it is set, that gateway's
   payment notifications are refused, and a top-up is credited only when the buyer comes
   back to the site after paying.
5. **Check that `APP_URL` in `.env` is the address customers use.** Any other domain the
   site answers on, or an IP address a monitor checks, goes in `APP_TRUSTED_HOSTS`,
   separated by commas; a request for any other host is now refused. If `APP_URL` is
   still `http://localhost`, nothing is refused, but a warning is logged every day.
6. **Review SMS prices and tell customers about number rental** (see *Billing changes*).

## [1.0.0] - 2026-08-19

Callspan now runs on **Twilio or Plivo**. The provider is chosen on Admin → Telephony,
and the product does the same jobs on either: campaigns, the browser softphone, inbound
calls, call recording, keypad menus, two-way SMS, AI voice agents, buying numbers, KYC
phone verification and the inbound call queue. A database already in use is set to
Twilio automatically and nothing set up there moves.

**Plivo differs from Twilio in keypad campaigns**, and the choice is permanent. In a
campaign that asks the caller to press a key, the script plays *inside* the question on
Plivo, so a caller can cut it short by pressing a key early; on Twilio the script always
finishes first. And a Plivo caller who presses nothing hears a short line in English
("We didn't receive any input. Goodbye.") before the call ends, whatever language the
campaign is in. Campaigns that do not ask for a keypress sound the same on both. Some
Twilio-only features are also hidden on Plivo; they are listed under **Changed** below.

This release also repairs several things that had been failing quietly. **Five of those
repairs change billing, or change reported numbers, from the day of the deploy.**

### Billing and reporting changes

- **Campaign calls to an AI voice agent work again.** Those calls were dying after about
  8 seconds and the person who answered heard an error message. They now run as real
  conversations. Calls are charged by how long they last, so the credits taken for one of
  these calls rise roughly **thirtyfold**: an 8-second failure becoming a four-minute
  conversation. Telephony minutes and OpenRouter (AI model) spend rise by the same
  amount. Nothing in how credits are calculated changed; the calls are simply real now.
  **Review AI-agent campaign pricing before deploying.**
- **Long SMS messages are billed correctly.** A message the carrier splits into three
  parts used to be charged as one. It is now charged as three, a real increase in SMS
  cost for the platform and for customers.
- **AI-agent profit figures fall to the truth.** AI-agent call records never closed, so
  the length and the carrier cost of those calls were never written down and the profit
  dashboard showed a better margin than was real. Those records close now. The margin
  shown will drop. It was never as high as the old figure.
- **Conversation turn counts show about a third of their old value.** One exchange with
  an AI agent was counted three times, both on screen and in CSV exports. Calls from
  before the deploy keep their inflated figure, so there is a visible step down at the
  deploy date. Same conversations, counted correctly.
- **An inbound call queue owned by a customer now connects callers to agents.** On
  Twilio, a queue belonging to anyone other than an admin failed silently: the caller
  waited on hold while the agent was told there was nobody in the queue. It works now,
  so those calls connect, and they are charged like any other call.
- **Scheduled jobs need no edit.** `twilio:fetch-pricing` still works exactly as it did.

### Added

- **Telephony provider choice on Admin → Telephony**, Twilio or Plivo. The choice is
  permanent (see deploy note 6).
- **Telephony page in the admin panel.** One place to see which provider is in use,
  enter account credentials and check them against the provider before saving.
- **Plivo across the whole product**: outbound campaign calls with text-to-speech or
  pre-recorded audio, inbound call routing, the browser softphone, call recordings,
  keypad (IVR) input, two-way SMS, AI voice agents, and buying and releasing numbers.
- **KYC phone verification on Plivo.** A six-digit code sent as an ordinary SMS from
  the platform's own number, valid for ten minutes, with a hard limit of five attempts
  that simultaneous guesses cannot get past. The code is never stored in readable form.
- **Country pricing for Plivo.** `pricing:fetch` imports Plivo's published rates for
  every country into the pricing rules, keeps everything it fetched even if the provider
  stops answering part way, and logs every country it could not price so those rates can
  be set by hand. **Set them.** Until a country has a rate of its own, calls and messages
  to it are charged at the **US** rate, which is below carrier cost for every destination
  dearer than the US.
- **The inbound call queue works on Plivo.** Each waiting caller gets their own room and
  the agent joins it. If the agent's phone does not answer, the caller returns to the
  queue for the next agent instead of being dropped.
- **Webhook signature checking for Plivo**, the same protection Twilio calls already
  had, so nothing can fake a call or message notification.

### Changed

- **Cost lines no longer name the carrier.** An AI-agent cost entry that read
  "Twilio: …" now reads "Telephony: …", so nothing in the product tells customers which
  company carries the calls.
- **`twilio:fetch-pricing` is now another name for `pricing:fetch`**: same command,
  same options, same output, and it fetches from whichever provider is in use. Existing
  cron entries and the scheduler need no edit.
- **On Plivo, features only Twilio offers are hidden instead of shown broken**: SIP
  trunking, BYOC (bring your own carrier), Twilio account migration, geographic call
  permissions, the softphone's hold button, placing an outbound AI-agent call from the
  agent page, and every answering-machine statistic (the campaign "Answered" count, the
  campaign list's answer rate and the analytics dashboard's answered figure), all of
  which count only calls confirmed by answering-machine detection, which is not switched
  on for Plivo. **Nothing is hidden on Twilio.**
- **REST API:** a campaign's type is now reported as `tts` or `audio`, which is what the
  API documentation has always promised. It previously came back as the internal values
  `text_to_speech` and `voice_to_voice`. The whole API speaks the documented words now:
  campaign responses, the campaign embedded in a call response, and filtering a campaign
  list by type, which previously accepted only the internal values and matched them as a
  substring, so the documented `tts` returned an empty list. The filter now takes exactly
  `tts` or `audio` (a comma-separated list of the two is accepted), which also means a
  partial word such as `speech` no longer matches anything. The old internal values still
  work. Sequence success and conversion rates come back as numbers now (`12.5`) rather
  than quoted strings (`"12.50"`), and so do message-variant answer rates, completion
  rates and effectiveness scores on `GET /api/v1/campaigns/{id}/variants` (`33.33`, not
  `"33.33"`). Integrations that read or write the old values need updating.

### Fixed

- **Deploys no longer leave screens showing raw key names.** The interface reads its
  wording from the database, and that wording was only ever loaded when the database was
  first set up, so anything added later showed the key instead of the words, for example
  `admin.telephony.locked_to` where **Locked to** belongs. The migrations in deploy note 1
  now load everything missing, in every language. Wording rewritten under **Languages**
  is kept exactly as written. If a screen still shows key names afterwards, run
  `php artisan translations:seed-keys` and then `php artisan cache:clear`.
- **The embeddable softphone loads its stylesheet.** The snippet under **Settings → API
  Keys** now includes a `<link>` line for it. A customer who pasted the snippet before
  this release needs to copy it again from that screen, or add
  `<link rel="stylesheet" href="https://YOUR-DOMAIN/widget/softphone.css">` above the
  script tag, or the widget on their site stays unstyled.
- **Campaign calls and manual calls work with credentials set in the admin panel.** The
  app looked for telephony credentials attached to the individual user and gave up when
  it found none, instead of falling back to the credentials entered in the admin panel.
- **AI voice agents stop forgetting the conversation.** The agent was handed the oldest
  few exchanges, in reverse order, so after about three exchanges it answered as though
  the call had just begun. Its replies will be noticeably different from the fourth
  exchange onwards.
- **An AI agent set to transfer to a human, with no transfer number filled in, no
  longer drops the call with an error.** It speaks its closing line and hangs up.
- **A repeated notification about the same AI-agent call no longer re-runs the AI
  model**, so a provider retry cannot bill twice for one exchange.
- **A live call is no longer killed while it is still connected.** The sweeper that
  clears stuck calls was marking any call still connected after five minutes as failed
  and dialling that contact again while the first call was still up: the same person
  called twice and charged twice, and counted as both failed and completed. AI-agent
  conversations routinely run longer than five minutes. Calls now wait for the provider
  to report how they ended.
- **Two agents can no longer be handed the same waiting caller.** When two agents take a
  queued call at the same moment, one gets that caller and the other gets the next one.
- **SMS delivery outcomes that used to fail to record are stored**: undelivered,
  accepted, scheduled, sending, read and cancelled. A read receipt deliberately does not
  start a charge.
- **SMS sends that fail are reported as failed** instead of being counted as successes,
  so delivery figures are honest.
- **Signing out disconnects the browser softphone.** It previously stayed registered
  with the provider, so a signed-out browser could still receive calls.
- **Follow-up sequences work again, in full.** The sequence list and the sequence editor
  returned an error page on MySQL, which production uses, and enrolling a contact failed
  there with a message that wrongly blamed "already enrolled or at capacity". The
  sequence detail page failed on every database. All of it works.
- **Creating a campaign through the REST API works on MySQL.** It always failed there.

### Security

- **Rotate telephony credentials: `.env` was being copied every day.** The app copied
  `.env` to `storage/backups/env/` on the first visit of each day and kept the last 30
  days of copies. Every secret in `.env` (telephony account ID and auth token, payment
  gateway keys, mail password, application key) sat in those copies in plain text,
  readable by anyone with access to `storage/` or an old server backup.
- **The Twilio client is never built from empty credentials.** Where credentials were
  missing, the telephony library could quietly fall back to whatever `TWILIO_*` values
  happened to exist in the server's environment. That path is closed.
- **Plivo webhooks are signature-checked** before the app acts on them.

### Deploy notes

The migrations set the platform to Twilio automatically. Numbers, campaigns,
credentials, call history and SMS history are untouched and keep working as before. The
database only gains columns, a record of the provider in use, and one extra value in the
SMS status list; no row is deleted or converted and no table is rebuilt, which matters
for the large tables. Historic turn counts and AI-agent profit figures are not restated,
so expect a visible step in any chart that crosses the deploy date.

1. **Run migrations** before anyone uses the site: `php artisan migrate`.
2. **Clear cached configuration**: `php artisan config:clear`. A config cached with
   `config:cache` knows nothing about telephony providers, and the app will not start
   correctly without this.
3. **Restart queue workers**: `php artisan queue:restart` (or `pm2 restart all`). A
   running worker holds the old code in memory for up to an hour, so without this old
   code runs against the new database. Campaigns, imports, SMS sending and follow-up
   sequences do nothing unless the workers and the scheduler are running.
4. **Review AI-agent campaign pricing** before the next campaign launches. Those calls
   now run to their natural length and cost far more per call.
5. **Rotate telephony credentials and empty `storage/backups/env/`** (see **Security**):
   issue new credentials in the provider's console and enter them in the admin panel.
6. **Switching to Plivo is permanent.** The only way out is the "Reset telephony" tool
   in the admin panel, and it cannot be undone. It deletes provider credentials and
   settings, SIP and BYOC trunk setup and call-queue records, and releases every phone
   number inside the app. Users, credits, contacts, campaigns, call history and message
   history are kept, though campaigns and AI agents keep their settings while losing the
   number they were attached to, and phone number requests still waiting for approval are
   cancelled. It cancels nothing at the provider: those numbers and trunks stay on the
   Twilio or Plivo account and keep costing money until removed there.
