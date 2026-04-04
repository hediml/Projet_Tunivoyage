# TuniVoyage Project Explanation

## 1. What this project is

This project is a hybrid application:

- It contains a Symfony 6.4 skeleton (`public/`, `src/`, `config/`, `vendor/`, `bin/`, `var/`).
- The real business flow of the forum, comments, private messages, login, and admin moderation is implemented in a custom PHP MVC layer.
- That custom MVC layer has now been grouped under one folder named `SCR/`.

In practice, Symfony is mainly used here as the bootstrapping shell and environment wrapper, while the real page routing and page rendering happen in the root [`index.php`](/c:/Users/HP/Esprit-PIDEV-3A13-2526-TuniVoyage-hedi_web/index.php).

## 2. Current high-level structure

Important folders now:

- `SCR/`: your custom MVC application.
- `assets/`: source CSS and JavaScript used by the pages.
- `config/`: Symfony and database configuration.
- `public/`: web-accessible entrypoint and public assets/uploads.
- `src/`: Symfony application namespace (`App\...`), mostly scaffolded for now.
- `vendor/`: Composer-installed third-party packages.
- `var/`: generated cache and logs.
- `uploads/`: legacy upload storage root.

Important root files:

- `index.php`: the main custom router/controller dispatcher.
- `composer.json`: PHP dependencies plus autoload rules.
- `.env`: environment variables and database connection settings.
- `reverse-engeneering.php`: helper page that explains the reverse-engineered schema.
- `start.ps1`: local launch helper for Windows.

## 3. The `SCR` folder

`SCR` is now the home of the MVC part of the app.

- `SCR/controllers/`: request orchestration and validation.
- `SCR/models/`: direct PDO database access.
- `SCR/views/`: HTML/PHP templates rendered by the router.

This separation follows MVC:

- Model = reads/writes data.
- View = renders the HTML interface.
- Controller = validates inputs, calls models, decides success/failure.

## 4. `SCR/controllers/` explained

### `SCR/controllers/PostController.php`

Purpose:

- Handles forum post operations.
- Sits between the main router and the `Post` model.

Main code responsibilities:

- Creates a `Post` model instance in the constructor.
- `index()` loads all posts from the model and returns them as an array.
- `getById($id)` validates the id and returns one post or `null`.
- `create($data, $files)` validates content and user, uploads an optional image, normalizes sentiment, sanitizes text, then calls the model insert.
- `update($id, $data, $files)` validates the post id, loads the existing post, validates new content, optionally replaces the image, and updates the row.
- `delete($id, $withComments)` deletes either only the post or the post plus its comments.

Important implementation details:

- Post length is constrained with constants: minimum `5`, maximum `500`.
- HTML is stripped from post text with `strip_tags`.
- Sentiment is normalized to only `positive`, `negative`, or `neutral`.
- Uploaded images are validated for size and MIME type.
- Uploaded files are stored in `public/uploads/posts`.
- File names are sanitized and prefixed with `time()` to reduce collisions.

Why this file matters:

- It centralizes business rules for forum posts instead of leaving them scattered in `index.php`.

### `SCR/controllers/CommentController.php`

Purpose:

- Manages adding and deleting comments.

Main code responsibilities:

- Builds a `Comment` model in the constructor.
- `add($data)` validates the payload, sanitizes comment text, supports threaded replies through `parent_comment_id`, and inserts the comment.
- `delete($id)` validates and deletes one comment.

Important implementation details:

- Requires a valid `post_id`.
- Requires a valid authenticated `user_id`.
- Rejects empty comments.
- Limits comment length to `1000` characters.
- If a reply is posted, it checks whether the parent comment exists and belongs to the same post.

Why this file matters:

- It protects comment integrity so replies cannot point to invalid parent comments.

### `SCR/controllers/MessageController.php`

Purpose:

- Handles private messaging and attachment uploads.

Main code responsibilities:

- Creates a `Message` model.
- `conversations($user_id)` returns the user conversation list.
- `chat($user1_id, $user2_id)` marks the conversation as read, then loads message history.
- `send($data, $files)` validates sender, receiver, text, and attachment, uploads the optional file, then stores the message.
- `sync($user1_id, $user2_id, $last_id)` supports chat polling for newer messages.
- `allForAdmin()` returns all messages for moderation.
- `delete($id)` deletes a message by id.

Important implementation details:

- Prevents sending a message to yourself.
- Accepts either text, an attachment, or both.
- Limits message content to `1000` characters.
- Limits attachments to `8 MB`.
- Only image MIME types are allowed.
- Stores uploaded files in `public/uploads/messages`.
- Returns structured attachment metadata: path, MIME type, original name.

Why this file matters:

- It is the service layer behind the AJAX chat experience.

### `SCR/controllers/AdminForumController.php`

Purpose:

- Provides admin-only moderation actions for forum posts and comments.

Main code responsibilities:

- Wraps `PostController`, `CommentController`, and `Comment` model usage.
- `listPosts()` returns all posts.
- `getPost($id)` loads a single post.
- `updatePost($id, $data, $files)` reuses the post controller update logic.
- `deletePost($id)` deletes the post with related comments.
- `listComments()` returns comments with joined user/post data for moderation tables.
- `deleteComment($id)` deletes one comment.

Why this file matters:

- It keeps admin concerns separate from normal user routes.

### `SCR/controllers/AdminMessageController.php`

Purpose:

- Admin wrapper for private-message moderation.

Main code responsibilities:

- Internally uses `MessageController`.
- `listMessages()` returns all messages for the admin table.
- `deleteMessage($id)` removes one message.

Why this file matters:

- It is intentionally thin because the heavy logic already exists in `MessageController`.

## 5. `SCR/models/` explained

These files are close to the database. They use PDO directly and mostly map methods to SQL queries.

### `SCR/models/User.php`

Purpose:

- Database model for the `users` table.

Main code responsibilities:

- Stores connection in `$this->conn`.
- `login($email, $password)` fetches one user by email and compares the stored password with the input.
- `readAll()` returns all user ids and usernames.
- `readOne($id)` returns a full row by `id_user`.
- `readByEmail($email)` returns a full row by email.

Important code observation:

- Password comparison is plain equality (`$row['password'] == $password`), so this login flow is using un-hashed passwords in the current code. That works functionally but is not secure for production.

Why this file matters:

- Authentication, user lookup, and conversation recipient lists depend on it.

### `SCR/models/Post.php`

Purpose:

- Database model for the `posts` table.

Main code responsibilities:

- `read()` loads all posts with joined usernames and sorts newest first.
- `readOne()` loads the current `post_id` into the object properties.
- `getById($id)` returns one post row directly.
- `create()` inserts a post with content, user id, image, and sentiment.
- `update()` updates post text, image, and sentiment.
- `delete()` deletes one post.
- `deleteWithComments()` wraps deletion in a transaction, removes related comments first, then removes the post.

Important code details:

- Joined usernames come from the `users` table.
- The transaction in `deleteWithComments()` reduces partial-delete risk.
- The schema file shows more post-related columns than the code uses, such as detected landmark/location/emotion fields. Those fields currently exist in the database but are ignored by this model.

Why this file matters:

- It is the data backbone of the forum feed and admin post moderation.

### `SCR/models/Comment.php`

Purpose:

- Database model for the `comments` table.

Main code responsibilities:

- `readByPostId($post_id)` loads all comments for one post with usernames, oldest first.
- `readAllForAdmin()` loads all comments with usernames and the related post content.
- `create()` inserts a comment and supports `parent_comment_id` for threaded replies.
- `delete()` runs a transaction that first reparents direct children to `NULL`, then deletes the requested comment.

Important code details:

- The delete logic preserves reply visibility instead of deleting the whole subtree.
- This is why removing one parent comment does not automatically remove all nested replies.

Why this file matters:

- It supports both normal comments and threaded discussion behavior.

### `SCR/models/Message.php`

Purpose:

- Database model for the `messages` table.

Main code responsibilities:

- `readChat($user1_id, $user2_id)` returns full message history between two users.
- `readSync($user1_id, $user2_id, $last_id)` returns only newer messages for polling.
- `create()` inserts a new message plus optional file metadata.
- `getConversations($user_id)` builds a conversation list showing the other user, the last message, attachment hint, time, and unread count.
- `markConversationAsRead($current_user_id, $other_user_id)` updates unread messages to `is_read = 1`.
- `readAllForAdmin()` loads all messages with sender and receiver names.
- `delete()` removes a message.

Important code details:

- The conversation query uses grouped SQL logic to find the latest message per conversation.
- The admin query is separate because moderation needs sender and receiver names together.
- The schema contains fields like `likes_count` and `liked_by_user_ids`, but the current UI and controller logic do not use them.

Why this file matters:

- It powers the chat list, live sync, unread count, and moderation screen.

## 6. `SCR/views/` explained

Views are PHP templates. They expect data variables prepared by `index.php` and the controllers.

### `SCR/views/layout/`

#### `SCR/views/layout/header.php`

Purpose:

- Starts the HTML page and renders the main navigation.

Main code responsibilities:

- Declares the document, language, title, and CSS include.
- Reads the current session role and computes `$isAdmin`.
- Conditionally shows the top navigation unless `$hideGlobalNav` is set.
- Renders flash success/error messages from the session.
- Opens the main content container.

Why it matters:

- Almost every page includes this file first, so it is the common layout shell.

#### `SCR/views/layout/footer.php`

Purpose:

- Closes the layout and loads the shared JavaScript validator.

Main code responsibilities:

- Closes the content container.
- Prints the footer copyright.
- Loads `assets/js/validation.js`.
- Closes `body` and `html`.

### `SCR/views/auth/`

#### `SCR/views/auth/login.php`

Purpose:

- Login form for the custom session-based auth flow.

Main code responsibilities:

- Shows the app branding and login title.
- Posts to `index.php?action=login`.
- Carries the `next` hidden field so the user can be redirected after login.
- Uses HTML constraints such as `required` and `maxlength`.

Why it matters:

- It is the entry page for the whole app when the user is not authenticated.

### `SCR/views/posts/`

#### `SCR/views/posts/index.php`

Purpose:

- Main forum feed page.

Main code responsibilities:

- Reads session role and user id.
- If logged in, shows the create-post form inline at the top.
- Iterates over `$posts`.
- For each post, computes the sentiment badge label and image URL.
- Shows delete action only for the post owner or admin.
- Includes `_comments_thread.php` to render threaded comments for that post.
- Shows the add-comment form below each post.
- Contains small inline JavaScript for reply-form toggling and image-file label updates.

Important code details:

- Uses `nl2br(htmlspecialchars(...))` to safely preserve new lines.
- Uses `mediaUrl()` from `index.php` so stored relative paths become valid public URLs.
- This page mixes PHP rendering and a small amount of page-local JavaScript.

#### `SCR/views/posts/create.php`

Purpose:

- Dedicated page for creating a new post.

Main code responsibilities:

- Renders a form with content, optional image, and sentiment selection.
- Posts to `index.php?action=posts_create`.
- Uses form validation attributes.

Why it matters:

- It provides a second way to create posts besides the inline form on the forum page.

#### `SCR/views/posts/view.php`

Purpose:

- Detail page for a single post.

Main code responsibilities:

- Shows author, date, sentiment, content, and optional image.
- Includes `_comments_thread.php` for the threaded comment tree.
- Renders a comment form scoped to this post.
- Includes a "Retour au Forum" link.
- Contains the same reply-form toggle helper used by the feed view.

Why it matters:

- It is the full post view used when the user wants a dedicated page instead of the feed card.

#### `SCR/views/posts/_comments_thread.php`

Purpose:

- Shared partial that renders nested comments recursively.

Main code responsibilities:

- Receives a flat `$comments` array.
- Builds `$childrenByParent` to organize comments by parent id.
- Defines a recursive closure `$renderCommentNode`.
- Renders delete links only when the current user owns the comment or is admin.
- Renders a hidden reply form under each comment for authenticated users.

Important code details:

- Indentation is visual only and based on nesting depth.
- The recursive closure is the key code pattern in this file.
- This file is reused by both `posts/index.php` and `posts/view.php`.

Why it matters:

- It is the core piece that turns flat database rows into a threaded conversation UI.

### `SCR/views/messages/`

#### `SCR/views/messages/conversations.php`

Purpose:

- Conversation list page for the private messaging system.

Main code responsibilities:

- Computes total unread messages.
- Builds an "available users" list for starting new conversations.
- Sorts users alphabetically.
- Formats time labels for the conversation list.
- Builds short message previews.
- Shows unread badges and quick links.
- Contains JavaScript for live search and toggling the user picker panel.

Important code details:

- It blends server-rendered data with client-side filtering.
- When there is no conversation yet, it shows a button to start messaging.

Why it matters:

- This is the chat inbox screen.

#### `SCR/views/messages/chat.php`

Purpose:

- Actual one-to-one chat page.

Main code responsibilities:

- Renders message bubbles differently depending on sender.
- Shows optional image attachments inline.
- Provides a form for message text and optional image attachment.
- Uses JavaScript `fetch()` for sending new messages without a full page reload.
- Polls `messages_sync` every 3 seconds with `setInterval`.
- Escapes HTML in JavaScript before injecting new messages into the DOM.

Important code details:

- `lastId` is used so sync only asks for newer messages.
- `renderAttachment()` reconstructs a public URL from the stored relative path.
- `syncMessages()` appends only new messages to the chat box.

Why it matters:

- It is the most interactive page in the project and behaves like a lightweight live chat.

### `SCR/views/users/`

#### `SCR/views/users/list.php`

Purpose:

- Simple user directory for starting private conversations.

Main code responsibilities:

- Iterates through `$users`.
- Skips the currently logged-in user.
- Displays a card with the user initial and username.
- Links directly to `chat&with=<id>`.

Why it matters:

- It is the manual fallback entry into the messaging system.

### `SCR/views/admin/`

#### `SCR/views/admin/dashboard.php`

Purpose:

- Landing page for moderation features.

Main code responsibilities:

- Shows three cards:
- Forum posts moderation.
- Forum comments moderation.
- Private message moderation.

Why it matters:

- It is the admin navigation hub.

#### `SCR/views/admin/forum/list_posts.php`

Purpose:

- Admin table of all forum posts.

Main code responsibilities:

- Renders a table with id, author, content, sentiment, creation date, and actions.
- Includes edit and delete actions.
- Uses a confirmation dialog before deletion.

Why it matters:

- This is where admins review and manage forum content.

#### `SCR/views/admin/forum/edit_post.php`

Purpose:

- Admin form for editing one post.

Main code responsibilities:

- Shows the current post content in a textarea.
- Lets the admin modify sentiment.
- Allows optional image replacement.
- Displays the current image preview if one exists.

Why it matters:

- This is the only place where a post can be edited in the current app.

#### `SCR/views/admin/forum/list_comments.php`

Purpose:

- Admin table of all comments.

Main code responsibilities:

- Shows id, user, post id, comment text, post excerpt, creation date, and delete action.
- Truncates the related post content for readability.
- Uses a confirmation dialog before deletion.

Why it matters:

- It gives moderators a central place to remove problematic comments.

#### `SCR/views/admin/messages/list_messages.php`

Purpose:

- Admin table of all private messages.

Main code responsibilities:

- Shows id, sender, receiver, message text, creation date, and delete action.
- Uses a confirmation dialog before deletion.

Why it matters:

- It is the moderation interface for the messaging feature.

## 7. The central file outside `SCR`: `index.php`

[`index.php`](/c:/Users/HP/Esprit-PIDEV-3A13-2526-TuniVoyage-hedi_web/index.php) is the real heart of the project.

What it does:

- Starts the PHP session.
- Defines `SCR_ROOT` so all MVC files are loaded from `SCR`.
- Loads the database config and MVC classes.
- Opens the PDO connection.
- Defines global helper functions:
- `appBasePath()`: figures out the base URL path.
- `appUrl($path)`: builds app-relative URLs.
- `detectActionFromRequest()`: converts URL paths or query strings into actions.
- `isAuthenticated()`: checks login state from the session.
- `mediaUrl($path)`: converts stored media paths into browser URLs.
- `sanitizeReturnPath()`: reduces open-redirect risk by allowing only approved internal paths.
- `isAdminRole()`: checks for `ROLE_ADMIN`.
- `requireAuth()`: blocks unauthenticated access.
- `requireAdminRole()`: blocks non-admin access.
- Restores the session role/email if the user id exists in the session.
- Uses one large `switch($action)` block as a custom router.

What routes the switch handles:

- Login and logout.
- Forum feed.
- Post creation, deletion, and detail page.
- Comment add/delete.
- Conversation list and chat page.
- AJAX send and message sync.
- User directory.
- Admin dashboard, post moderation, comment moderation, message moderation.

Why it matters:

- Even though Symfony exists in the project, this file is currently acting as the app controller front door.

## 8. Other folders and files outside `SCR`

### `assets/`

#### `assets/css/style.css`

Purpose:

- Main stylesheet for the custom MVC UI.

What it contains:

- CSS variables for the green branding theme.
- Shared layout styles for navbar, cards, buttons, forms, flashes.
- Chat bubble styling.
- Forum post and threaded-comment styling.
- Admin table styling.
- Mobile adjustments for smaller screens.

Why it matters:

- Nearly all visual identity comes from this one file.

#### `assets/js/validation.js`

Purpose:

- Simple client-side form validation.

What it does:

- Hooks all forms with `data-validate`.
- Checks required fields.
- Checks `minlength` and `maxlength`.
- Marks invalid inputs with red borders.
- Inserts or removes `.error` messages dynamically.

Why it matters:

- It gives immediate feedback before the form is submitted to the server.

### `public/`

#### `public/index.php`

Purpose:

- Symfony-compatible public entrypoint.

What it does:

- Loads Composer autoload.
- Loads `.env` through Symfony Dotenv.
- Changes directory to project root.
- Requires the custom root `index.php`.

Why it matters:

- This is the file that should be exposed by the web server.

#### `public/reverse-engeneering.php`

Purpose:

- Public wrapper that exposes the root reverse-engineering page.

What it does:

- Simply requires `../reverse-engeneering.php`.

#### `public/assets/`

Purpose:

- Publicly served copies/paths for CSS and JavaScript.

Observation:

- The project also keeps `assets/` at the root. The root folder is the source version; the `public/assets/` path is what browsers actually request.

#### `public/uploads/`

Purpose:

- Public storage for uploaded files.

What it contains:

- `.gitkeep` to preserve the folder in git.
- Uploaded images such as the sample `1775251798_clothes_logo.png`.

Why it matters:

- Images attached to posts and messages are stored under public paths so the browser can display them.

### `config/`

This folder is mostly Symfony configuration.

#### `config/database.php`

Purpose:

- Custom database bootstrap for the legacy MVC layer.

What it does:

- Defines the `Database` class.
- Reads connection values from environment variables.
- Builds a MySQL PDO DSN.
- Returns a PDO connection with `utf8mb4`.
- Enables exception mode on PDO.

Why it matters:

- Your custom MVC code depends on this file, not on Doctrine ORM.

#### `config/routes.yaml`

Purpose:

- Symfony route discovery config.

What it does:

- Tells Symfony to look for attribute routes in `src/Controller/`.

Observation:

- In this project, the real page routing is not using those Symfony controllers yet. The custom `index.php` switch is the active router.

#### `config/services.yaml`

Purpose:

- Symfony service container defaults.

What it does:

- Enables autowiring/autoconfiguration for classes in `src/`.
- Excludes some folders like `src/Entity/` and `src/Kernel.php`.

Observation:

- Useful if you later migrate more logic into proper Symfony services/controllers.

#### `config/bundles.php`

Purpose:

- Registers Symfony bundles.

What it includes:

- Framework bundle.
- Doctrine bundle.
- Doctrine migrations.
- Twig.
- Security bundle.
- Monolog.
- Maker bundle in dev.
- Web profiler in dev/test.

Why it matters:

- This file tells Symfony which subsystems are enabled.

#### `config/preload.php`

Purpose:

- Production preload hook for Symfony cache/container optimization.

#### `config/packages/`

Purpose:

- Per-component Symfony package configuration.

Important files:

- `framework.yaml`: core framework settings.
- `doctrine.yaml`: Doctrine DBAL/ORM config for Symfony-side database integration.
- `doctrine_migrations.yaml`: migration system config.
- `security.yaml`: Symfony security config.
- `twig.yaml`: Twig config.
- `validator.yaml`: validation component config.
- `translation.yaml`: translation config.
- `routing.yaml`: router config.
- `monolog.yaml`: logging config.
- `mailer.yaml`, `messenger.yaml`, `notifier.yaml`: communication subsystems.
- `asset_mapper.yaml`: Symfony asset system.
- `cache.yaml`: caching config.
- `debug.yaml`, `web_profiler.yaml`: development tooling.

Important observation about `security.yaml`:

- Symfony security is configured with an in-memory provider, but the real login logic in this project is manual and session-based inside `index.php` plus `User.php`.
- That means Symfony security is scaffolded, but not the primary auth layer for the custom forum app.

#### `config/routes/`

Purpose:

- Environment-specific route fragments for framework/security/web profiler.

### `src/`

Purpose:

- Symfony namespace root (`App\...`).

Current state:

- [`src/Kernel.php`](/c:/Users/HP/Esprit-PIDEV-3A13-2526-TuniVoyage-hedi_web/src/Kernel.php) is the real active file here.
- `src/Controller/`, `src/Entity/`, and `src/Repository/` currently only contain `.gitignore`.

What that means:

- Symfony has been scaffolded correctly, but your business features have not been migrated into Symfony controllers/entities/repositories yet.

### `migrations/`

Purpose:

- Reserved place for Doctrine migration classes.

Current state:

- Only contains `.gitignore`.

What that means:

- The project has migration tooling installed, but migrations are not currently tracked in code here.

### `translations/`

Purpose:

- Reserved place for translation files.

Current state:

- Only contains `.gitignore`.

### `var/`

Purpose:

- Generated runtime files.

What it contains:

- `var/cache/`: Symfony cache.
- `var/log/`: log files.

Why it matters:

- This folder is generated and usually should not be edited manually.

### `vendor/`

Purpose:

- Third-party PHP packages installed by Composer.

Examples:

- Symfony components.
- Doctrine packages.
- PHPUnit.
- Twig.
- Monolog.

Why it matters:

- This folder is dependency code, not your application code.
- Normally you do not edit it manually.

### `bin/`

Purpose:

- Command-line launchers.

Important files:

- `bin/console`: Symfony CLI console entrypoint.
- `bin/phpunit`: PHPUnit test runner wrapper.

### `uploads/`

Purpose:

- Legacy upload folder kept at the project root.

Observation:

- The active upload logic in controllers writes to `public/uploads/posts` and `public/uploads/messages`.
- The root `uploads/` folder looks like leftover or parallel storage from earlier stages of the project.

## 9. Root files explained

### `.env`, `.env.dev`, `.env.test`

Purpose:

- Environment-specific settings.

Key values in `.env`:

- `APP_ENV=dev`
- `DATABASE_URL=...tunivoyagee...`
- `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`

Why they matter:

- They control the database and environment mode.

### `composer.json`

Purpose:

- Dependency manifest and autoload configuration.

Important things inside:

- PHP 8.1+ requirement.
- Symfony 6.4 packages.
- Doctrine, Twig, Monolog, PHPUnit, MakerBundle.
- PSR-4 autoload for `App\` => `src/`.
- Classmap autoload for `SCR/controllers/`, `SCR/models/`, and `config/database.php`.

Why it matters:

- This file explains that the project is both Symfony-based and still using the custom MVC classes.

### `composer.lock`

Purpose:

- Exact dependency versions lockfile.

### `symfony.lock`

Purpose:

- Extra metadata used by Symfony Flex recipes.

### `phpunit.dist.xml`

Purpose:

- PHPUnit configuration template.

Observation:

- The repository currently does not show a populated `tests/` folder, so the testing scaffold exists but is not fully used yet.

### `reverse-engeneering.php`

Purpose:

- Human-readable page explaining the reverse-engineered schema and MVC mapping.

What it does:

- Reads `schema.txt` and `tables.txt`.
- Displays them in styled HTML `<pre>` blocks.
- Explains where the MVC folders live.

### `schema.txt`

Purpose:

- Database schema dump/reference notes.

What it reveals:

- Posts, comments, messages, and users contain more columns than the code currently uses.

Examples of currently unused schema fields:

- Posts: detected landmark/location/emotion columns.
- Messages: emotion tag, likes metadata.
- Users: verification/profile/face-vector related fields.

Why it matters:

- It shows the database is richer than the current UI implementation.

### `tables.txt`

Purpose:

- List of tables found in the `tunivoyagee` database.

Why it matters:

- It shows this forum/messaging module is only part of a larger database with reservations, destinations, orders, chatbot tables, and other business domains.

### `start.ps1`

Purpose:

- Windows helper script to start the project locally with Symfony CLI.

What it does:

- Accepts `Port`, `BindHost`, and `NoBrowser`.
- Checks whether Symfony CLI is installed.
- Checks whether the desired port is already in use.
- Opens the browser to `/login/` unless disabled.
- Starts `symfony server:start`.

Why it matters:

- It is the easiest way to launch the app on a Windows machine.

### `.gitignore`

Purpose:

- Tells git which generated/local files should not be committed.

### `.idea/`

Purpose:

- PhpStorm/IDE project settings.

### `.sixth/`

Purpose:

- Workspace/tooling-related scaffold or temporary generator content.

Observation:

- It is not part of the runtime application itself.

### Temporary text files such as `tmp_cookie*.txt`, `users_*`, `tunivoyagee_users_*`

Purpose:

- These look like investigation, verification, or debugging artifacts used during development or reverse-engineering.

Why they matter:

- They are not part of the normal runtime flow, but they document past checks and experiments.

## 10. Database and code relationship

Main code-visible tables:

- `users`
- `posts`
- `comments`
- `messages`

How they connect:

- One user can create many posts.
- One post can have many comments.
- One comment can optionally point to a parent comment for threaded replies.
- One message has one sender and one receiver, both from `users`.

Important observation:

- The database appears to belong to a larger TuniVoyage platform.
- This codebase is currently implementing a forum + messaging slice of that larger platform.

## 11. Important technical observations about the current code

### Mixed architecture

- Symfony exists, but the active feature flow is still custom PHP MVC.
- Routing is manual in `index.php`.
- Database access is manual PDO in `SCR/models`.

### Security observations

- Login currently compares raw passwords directly instead of hashed passwords.
- Authorization is mostly session-based and enforced manually in `index.php`.
- `sanitizeReturnPath()` is a good defensive step against unsafe redirects.

### Good parts in the current code

- Clear separation between controllers, models, and views.
- Comment replies are supported.
- Message sync works with incremental polling.
- Upload validation exists for images and attachments.
- Admin moderation is separated from normal user views.

### Current limitations

- No proper hashed-password authentication.
- No complete automated test suite visible in the repo.
- Symfony entities/repositories/controllers are not being used for the real business flow yet.
- Some database columns exist but are not surfaced in the UI or models.

## 12. What changed in this task

I moved the custom MVC layer under `SCR/` and updated the app to use the new paths.

Files updated:

- [`index.php`](/c:/Users/HP/Esprit-PIDEV-3A13-2526-TuniVoyage-hedi_web/index.php): now defines `SCR_ROOT` and includes MVC files from `SCR`.
- [`composer.json`](/c:/Users/HP/Esprit-PIDEV-3A13-2526-TuniVoyage-hedi_web/composer.json): classmap updated to `SCR/controllers/` and `SCR/models/`.
- [`reverse-engeneering.php`](/c:/Users/HP/Esprit-PIDEV-3A13-2526-TuniVoyage-hedi_web/reverse-engeneering.php): MVC mapping text updated to show `SCR/...`.

Folders moved:

- `controllers/` -> `SCR/controllers/`
- `models/` -> `SCR/models/`
- `views/` -> `SCR/views/`

## 13. Verification

PHP syntax checks passed for:

- `index.php`
- `public/index.php`
- all files inside `SCR/controllers/`
- all files inside `SCR/models/`
- all files inside `SCR/views/`
- `reverse-engeneering.php`

Additional note:

- `composer dump-autoload` did not complete because Composer hit a sandbox working-directory path mismatch, not because of a PHP code error. The runtime application itself is still valid because the active boot flow uses direct `require_once` calls from `index.php`.
