# Contao Matomo Analytics Bundle

The Contao Matomo Analytics Bundle integrates Matomo (formerly Piwik) analytics directly into your Contao CMS backend using an external instance.

> [!WARNING]
> Version 2 requires Contao 5.7 and PHP 8.3. Use version 1 for older Contao 5 sites. Not compatible with Contao 4.

## Features

- **Automatically add the tracking code**: No need to manually add the tracking code to your website.
- **Seamless Matomo Integration**: Connect your Contao website to your Matomo analytics instance
- **Backend Dashboard**: View key analytics metrics directly in your Contao backend
- **Support for Multiple Websites** : Each root page can be associated with a different Matomo instance and/or website.
- **Works with every page layout**: legacy layouts and the Contao 5.7 Twig page layouts, CSP-ready (nonce + Matomo host allowed automatically).
- **Per-site access rights**: choose which root pages each user or group may see statistics for.
- **API key kept secret**: stored encrypted, masked in the form, and sent to Matomo in the POST body (never in a URL).
- **Matomo outages handled**: short timeouts, errors logged, and a clear message in the backend instead of a crash.

## Requirements

- PHP 8.3 or higher
- Contao 5.7
- A running Matomo instance with API access
- Matomo API token with sufficient permissions

## Installation

### Via Composer (recommended)

```bash
composer require webexmachina/contao-matomo-analytics
```

### Via Contao Manager

1. Search for "contao matomo analytics" in the Contao Manager
2. Click on "Add"
3. Apply the changes and update the database

### Via ZIP file

1. Download the latest release from the [GitHub repository](https://github.com/Web-Ex-Machina/contao-matomo-analytics-bundle)
2. Extract the ZIP file
3. Copy the extracted files to the `vendor/webexmachina/contao-matomo-analytics` directory of your Contao installation
4. Update the composer.json file manually or run the Contao Install Tool

## Configuration

1. Log in to your Contao backend
2. Navigate to a root page in the page structure and click on the pen icon.
3. Configure the Matomo analytics settings for the page:
   - Matomo URL: The URL of your Matomo instance (e.g., https://analytics.example.com)
   - Matomo API Key: Your Matomo API authentication token
4. Save the configuration, after the refresh, the list will propose all the available websites choose one and save.

### Access rights

Administrators see the statistics of every site. Other users need:

1. The **Matomo statistics → Allowed sites** permission (user or user group, "extend"/"custom" rights) listing the root pages they may view.
2. To edit the Matomo settings of a root page, the `tl_page` Matomo fields must be allowed in the group's "Allowed fields" (`alexf`).

The tracking code is not added in the frontend preview.

## Usage

Once configured, you can access the analytics dashboard for each root page by:

1. Navigating to the page structure in the Contao backend
2. Clicking on the "Analytics" icon next to the page

The dashboard provides:
- Overview of key metrics for the last 30 days
- Detailed breakdown of visitor information
- Device and language statistics
- Conversion and referrer data
- A link to the full Matomo dashboard for more detailed analysis

## GDPR compliance

This bundle is only compatible with Matomo, once set up. It will always activate audience tracking.

The bundle assumes that the Matomo instance is configured to respect the privacy of European users. 
When a Matomo instance is correctly configured, the use of a cookie banner is not an obligation.

[Matomo : Analytics without consent or cookie banner](https://matomo.org/faq/new-to-piwik/how-do-i-use-matomo-analytics-without-consent-or-cookie-banner/)

## Known Issues

### I don't see the button in the list of root page actions.

Disable your ad blocker.

## Support

If you encounter any issues or have feature requests, please [create an issue](https://github.com/Web-Ex-Machina/contao-matomo-analytics-bundle/issues) on the GitHub repository.

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## License

This project is licensed under the Apache License 2.0 - see the [LICENSE](LICENSE) file for details.