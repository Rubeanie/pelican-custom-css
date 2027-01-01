# Custom CSS

![The Custom CSS page cut into strips, each styled with different CSS](https://raw.githubusercontent.com/Rubeanie/pelican-custom-css/main/.github/cover.jpg)

A [Pelican](https://pelican.dev) plugin for small CSS changes on top of your theme, like hiding a graph you don't need or changing a corner radius.

- Uses the same editor as Pelican's file manager, with suggestions, search and a color picker
- Points out mistakes while you type, like in VS Code, and offers fixes for common ones
- Applies to every panel page, including login and error pages
- Loads on top of whichever theme a user picks
- No build step

Needs Pelican 1.x.

## Install

1. Open **Plugins** in the admin area and click **Import from URL**, the globe icon.
2. Paste this link and submit:

   ```
   https://github.com/Rubeanie/pelican-custom-css/archive/refs/heads/main.zip
   ```

3. Open the **⋮** menu next to Custom CSS and click **Install**.

To update, import the same link again. Your CSS is kept.

## Use

Open **Custom CSS** in the admin area, write your CSS and save.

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

Issues are underlined while you type. Point at one to see what's wrong, or use the light bulb (`Ctrl+.`) to fix it. `F8` goes to the next one. The bar under the code counts them, and opens the list.

Red ones, like a missing `}`, can break the CSS around them, so saving stops until you fix them or choose **Save anyway**. Yellow ones, like a mistyped property, don't stop you.

You can style the editor on this page as well. `.custom-css-editor` is the whole block, and the classes of the bar and the list start with `custom-css-issues`.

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

Subfolders work too, like `url(images/logo.png)`. You can also link to a full web address, but every visitor's browser then contacts that site.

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
