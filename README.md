# Sort Changer

![License](https://img.shields.io/badge/license-MIT-blue.svg) [![Latest Stable Version](https://img.shields.io/packagist/v/huseyinfiliz/sort-changer.svg)](https://packagist.org/packages/huseyinfiliz/sort-changer) [![Total Downloads](https://img.shields.io/packagist/dt/huseyinfiliz/sort-changer.svg)](https://packagist.org/packages/huseyinfiliz/sort-changer)

A [Flarum](https://flarum.org) 2.1 extension that lets you choose the default discussion sort order for your forum.

## Features

- **Choose Your Default Sort**: Pick from every sort option registered by Flarum (`Latest`, `Top`, `Newest`, `Oldest`, `Title (A–Z)`, `Title (Z–A)`) and any compatible extensions installed on your forum.
- **Clean URLs & Seamless Loading**: Visitors land directly on your chosen sort order without extra page jumps or flicker, and the URL stays clean.
- **Full Visitor Freedom**: Everyone can still switch to any other sort—including **Latest**—whenever they want.
- **Sticky Behavior Control**: Keep stickied discussions pinned above your default sort order (works with Sticky and Stickiest), or disable pinning to enforce strict sorting.
- **Optional Tags Integration**: Optionally apply your default sort to tag pages that use *Use the forum default*. Tags with their own custom default sort are never overridden.
- **Safe Fallback**: If you later disable an extension that provided your chosen sort, your forum gracefully falls back to *Latest* without errors, and your saved setting stays visible in the admin panel.
- **Focused Scope**: Search results, *Following*, user profile discussions, private discussions, and other dropdown menus remain untouched.

## Requirements

- PHP `^8.3`
- Flarum `^2.1`

## Installation

```sh
composer require huseyinfiliz/sort-changer:"^2.1"
```

## Updating

```sh
composer update huseyinfiliz/sort-changer
php flarum cache:clear
```

## Configuration

Open **Admin → Extensions → Sort Changer** to configure:

- **Default Sort Order** (default: *Latest*)
- **Keep stickied discussions on top** (default: enabled)
- **Apply to tag pages without a custom default sort** (default: disabled)

## Links

- [Packagist](https://packagist.org/packages/huseyinfiliz/sort-changer)
- [GitHub](https://github.com/huseyinfiliz/sort-changer)
- [Discuss](https://discuss.flarum.org/d/38032-sort-changer-extension)
