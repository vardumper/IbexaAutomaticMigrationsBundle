<table align="center" style="border-collapse:collapse !important; border:none !important;">
  <tr style="border:0px none; border-top: 0px none !important;">
    <td align="center" valign="middle" style="padding:0 1rem; border:none !important;">
      <a href="https://ibexa.co" target="_blank">
        <img src="https://vardumper.github.io/extended-htmldocument/logo-ibexa.svg" style="display:block; height:75px; width:auto; max-width:300px;" alt="Ibexa Logo" />
      </a>
    </td>
    <td align="center" valign="middle" style="padding:0 1rem; border:none !important;">
      <a href="https://www.php.net/manual/de/class.dom-htmldocument.php" target="_blank">
        <img src="https://vardumper.github.io/extended-htmldocument/data-migration.png" style="display:block; height:95px; width:auto; max-width:220px;" alt="Database Migrations Icon" />
      </a>
    </td>
  </tr>
</table>
<h1 align="center">IbexaAutomaticMigrationsBundle</h1>

<p align="center"><a href="https://cohesivo.com" target="_blank"><img src="https://cohesivo.com/frontend/images/svg/logotypes/cohesivo-by-ibexa-logo-icon-gradient-name-dark.svg" style="display:block; height:75px; width:auto; max-width:300px;" alt="Cohesivo by Ibexa" /></a></p>
<p align="center" dir="auto"><a href="https://dtrack.erikpoehler.us/projects/8ab8351a-ed65-469a-9e36-8422b53592ef">
  <img src="https://dtrack.erikpoehler.us/api/v1/badge/vulns/project/8ab8351a-ed65-469a-9e36-8422b53592ef?apiKey=odt_nG83W_EAcQZkk6b5KqknIVoK8nfNjSz38Ompnn"></a>
  <a href="https://github.com/vardumper/IbexaAutomaticMigrationsBundle/releases/latest" rel="nofollow">
  <img src="https://img.shields.io/github/v/release/vardumper/IbexaAutomaticMigrationsBundle" alt="Latest release" />
</a>
<a href="https://packagist.org/packages/vardumper/ibexa-automatic-migrations-bundle" rel="nofollow"><img src="https://img.shields.io/packagist/dt/vardumper/ibexa-automatic-migrations-bundle" alt="Total Downloads" style="max-width: 100%;"></a>
<img src="https://img.shields.io/badge/unit%20tests-passing?style=flat&color=%2334c431" alt="Unit tests passing" style="max-width: 100%;">
<img src="https://raw.githubusercontent.com/vardumper/IbexaAutomaticMigrationsBundle/refs/heads/main/coverage.svg" alt="Code Coverage" />
<img src="src/Resources/badges/ibexa-6.svg" alt="Ibexa 6.x" />
<img src="src/Resources/badges/cohesivo-6-grey.svg" alt="Cohesivo 6.x" />
<img src="src/Resources/badges/cohesivo-6.svg" alt="Cohesivo 6.x" /></p>

This is a bundle for Ibexa DXP. It automatically creates migrations for content types and content type groups.
The goal is to eliminate the need to manually create migrations or test them – instead have Ibexa auto-generate them for us whenever content types change.
Migrations are created in the default locations (in `src/Migrations/Ibexa/migrations` when using ibexa/migrations or in `src/MigrationsDefinitions` when using kaliop, tanoconsulting, mrk-te open source migration bundle).

## Requirements
* Ibexa DXP >= v5.0
* A migrations [bundle](https://packagist.org/packages/mrk-te/ibexa-migration-bundle2) if using Ibexa OSS

## Features
* Automatically create migrations when changes are made in the admin panel
* Supports Ibexa DXP v5.x Headless, Experience and Commerce editions via `ibexa/migrations`
* Supports Ibexa DXP v5.x. Open Source Edition via `mrk-te/ibexa-migration-bundle2`

## Supported Types of Migrations
* Content Type Group 
* Content Type
* Language
* Object State Group 
* Object State
* Role
* Section
* URL Wildcards
* URL Manager

## Installation

### With Symfony Flex (recommended)

The recipe is not part of the public recipe index — it is hosted in this repository. Add the endpoint to your project's `composer.json` once, keeping your existing endpoint (e.g. Ibexa's):

```json
"extra": {
    "symfony": {
        "endpoint": [
            "https://api.github.com/repos/ibexa/recipes/contents/index.json?ref=flex/main",
            "https://raw.githubusercontent.com/vardumper/IbexaAutomaticMigrationsBundle/main/flex/index.json"
        ]
    }
}
```

Then install the bundle:

```bash
composer require vardumper/ibexa-automatic-migrations-bundle
```

Symfony Flex will automatically:
- Register the bundle in `config/bundles.php`
- Copy a default configuration to `config/packages/ibexa_automatic_migrations.yaml`

### Without Symfony Flex (manual)

#### 1. Install the bundle

```bash
composer require vardumper/ibexa-automatic-migrations-bundle
```

#### 2. Register the bundle in `config/bundles.php`

Remember that even though the bundle is activated for all environments, migration files are only created when `APP_ENV` is set to `dev`.

```php
return [
    // ...
    vardumper\IbexaAutomaticMigrationsBundle\IbexaAutomaticMigrationsBundle::class => ['all' => true],
];
```

#### 3. Create the package configuration

Create `config/packages/ibexa_automatic_migrations.yaml`:

```yaml
ibexa_automatic_migrations:
    enabled: true
    types:
        content: false
        content_type: true
        content_type_group: true
        section: false
        object_state: false
        object_state_group: false
        user: false
        user_group: false
        role: false
        language: false
        url: false
```

#### 4. Register the backend controller routes

Create `config/routes/dev/ibexa_automatic_migrations.yaml`:

```yaml
ibexa_automatic_migrations:
    resource: '@IbexaAutomaticMigrationsBundle/src/Controller/'
    type: attribute
```

To configure which migration types are generated, go to Admin > Migrations > Settings.

## Testing

This bundle uses [Pest](https://pestphp.com/) for testing.

### Running Tests

First, install the development dependencies:

```bash
composer install --dev
```

Then run the tests:

```bash
./vendor/bin/pest
```

### Coverage Report
You can also generate a coverage report by running the following command.
```
XDEBUG_MODE=coverage vendor/bin/pest --coverage-html=coverage-report
```

## Roadmap
* Allow admins to execute pending migrations in the admin panel
* Support more types of migrations, not only content types are relevant, but Languages, Sections, etc.
* Determine or allow configuring which Migration Bundle one wants to use (if kaliop and ibexa bundles are installed)
