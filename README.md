# Custom CSS

![The Custom CSS page cut into strips, each styled with different CSS](https://raw.githubusercontent.com/Rubeanie/pelican-custom-css/main/.github/cover.jpg)

A [Pelican](https://pelican.dev) plugin that adds a CSS editor to the admin area, for small changes that don't need a whole theme.

- CSS editor with syntax highlighting
- Points out mistakes before saving, like a missing semicolon or a mistyped property, using VS Code's CSS checker
- Applies to every panel page, including login and error pages
- Loads after the active theme, so you can override it
- No build step

Needs Pelican 1.x.

## Use

Install the plugin, open **Custom CSS** in the admin area, write your CSS and save.

```css
/* Square buttons */
.fi-btn {
    border-radius: 0;
}

/* Only on server pages */
.fi-panel-server .fi-btn {
    border-radius: 4px;
}

/* Only in dark mode */
.dark .fi-body {
    background-color: #111;
}
```

Each area has its own class: `.fi-panel-admin`, `.fi-panel-app` (the server list) and `.fi-panel-server`. Use your browser's inspector to find the class of anything else.

If your CSS has a mistake, it's listed under the code instead of being saved, often with a **Fix** button. You can always save anyway: the check may not know the newest CSS yet.

It's plain CSS, so Tailwind's `@apply` won't work. Tabs that are already open may need a refresh to show a change.

## Fonts and images

Put them in the panel's `storage/app/public` folder (`/pelican-data/storage` in Docker) and link to them by name:

```css
@font-face {
    font-family: "My Font";
    src: url(my-font.woff2);
}

:root {
    --font-family: "My Font";
}
```

Subfolders work too, like `url(images/logo.png)`. Files anywhere else on the server won't load. You can also link to a full web address, but every visitor's browser then contacts that site.

## If your CSS breaks the panel

Add `?custom-css=off` to any panel address, such as `/admin/custom-css?custom-css=off`, to load that page without your CSS. It works for anyone who can edit the CSS, and on the login page.

You can also turn the plugin off from the command line. Your CSS is kept.

```sh
php artisan p:plugin:disable custom-css
```

## Permissions

Root admins can always edit the CSS. To let someone else, give their role the **Update** permission under **Custom Css**.

Only give it to people you trust. CSS affects every user, and can disguise parts of a page or send information from it to another server.

Hiding something with CSS doesn't stop anyone using it. Use Pelican's own permissions for that.

## Where the CSS is stored

In `storage/app/public/custom-css.css`, which Pelican keeps when it updates. The file is public, so don't put anything secret in it.

Uninstalling the plugin leaves the file in place. Delete it if you no longer want it.

## License

[MIT](LICENSE)
