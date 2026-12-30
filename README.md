<div align="center">

**English** · [Français](README.fr.md)

# Maxcode Address Format for Magento 2

**Address field order set from the admin, in the checkout and in the customer address book. Free, no theme override.**

![License: free EULA](https://img.shields.io/badge/license-free%20EULA-1E4FA3)
![Magento 2.4](https://img.shields.io/badge/Magento-2.4.x-F26322)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4)

</div>

## The problem

Magento orders address fields the North American way: city before postcode, region before both.
The read-only address blocks of the checkout print "city, region postcode". The customer account
*Edit Address* form has its order hard-coded in its template and shows no address field added by
another module.

## Installation

```bash
bin/magento maintenance:enable
composer require "maxcode/module-address-format:*"
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy fr_FR en_US
bin/magento cache:flush
bin/magento maintenance:disable
```

- **Update**: the same commands, with `composer update "maxcode/*"` instead of the `composer require` line.
- Replace `fr_FR en_US` with the languages of your store and its admin.
- Developer mode: skip `setup:di:compile` and `setup:static-content:deploy`.

In production mode, also run `bin/magento setup:static-content:deploy`.

The module installs **disabled**: it changes nothing on the storefront until you set
**Stores › Configuration › Maxcode by eBusiness360.fr › Address Format › Enable** to Yes.

Requirements: Magento Open Source or Adobe Commerce 2.4.x, PHP 8.2 or later, `maxcode/module-core`.
Developed on Magento Open Source 2.4.8-p5 with PHP 8.3.

Settings: **Stores › Configuration › General › Address Format**, at store view scope.

## Checkout field order

- **Field order**: one code per line (`company`, `street`, `postcode`, `city`, `region_id`,
  `country_id`, `telephone`, `fax`, `vat_id`…). Default: company, street, postcode, city, region,
  country, telephone.
- Applies to the shipping form **and** to the billing form of every payment method. Address forms are
  recognised by their fields, not by a hard-coded `jsLayout` path.
- Fields not listed keep their place. The reordered block stays where it was: existing positions are
  redistributed, never renumbered from zero.
- **Postcode before city in address summaries**: the three read-only blocks (saved shipping addresses,
  shipping summary, billing details) print "postcode city", and the region only when there is one.
  Done with RequireJS mixins, no theme override.

## Address book

Customer account › Address Book › **Edit Address** (`customer/address/edit`, block
`customer_address_edit`).

When the module is enabled for the store view, it replaces the core template with its own, in two
columns driven by two settings, one code per line:

| Setting | Default |
|---|---|
| Address book form: left column (`address_book_left`) | `firstname`, `lastname`, `telephone`, `vat_id` |
| Address book form: right column (`address_book_right`) | `company`, `street`, `postcode`, `city`, `region`, `country_id` |

- Accepted codes: `firstname` or `lastname` (the whole name block, with prefix, middle name and suffix),
  `company`, `telephone`, `fax`, `street`, `vat_id`, `country_id`, `region` (or `region_id`), `city`,
  `postcode`, and the code of any field added by another module (see below).
- Fields listed in neither column go at the end of the right column, in core order. Unknown codes are
  ignored; a field listed twice only appears at its first place.
- Each field keeps the core markup: ids, validation classes, number of street lines, VAT number
  visibility, default address checkboxes and notices, form key, success and error URLs. The two columns
  are the two core `fieldset` elements, so theme CSS that puts them side by side applies unchanged.
- JavaScript is declared as in core (`directoryRegionUpdater` for country → region and optional
  postcode, `addressValidation` for the postcode warning). Breeze maps both names to its own
  components: nothing to add for a Breeze theme.
- Disabled (**Enable** set to No), the core form comes back unchanged.

## Adding a field from another module

A module adds a field by declaring a child block of `customer_address_edit` in its own
`view/frontend/layout/customer_address_form.xml`, with two arguments:

| Argument | Type | Purpose |
|---|---|---|
| `address_field_code` | string, required | code of the added field |
| `after_field` | string, optional | code of the field to display it after |

The names are exposed as constants:
`Maxcode\AddressFormat\ViewModel\AddressBookLayout::ARG_FIELD_CODE` and `::ARG_AFTER_FIELD`.

```xml
<page xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
      xsi:noNamespaceSchemaLocation="urn:magento:framework:View/Layout/etc/page_configuration.xsd">
    <body>
        <referenceBlock name="customer_address_edit">
            <block class="Magento\Framework\View\Element\Template"
                   name="vendor_module.address.reference"
                   template="Vendor_Module::address/reference.phtml">
                <arguments>
                    <argument name="address_field_code" xsi:type="string">buyer_reference</argument>
                    <argument name="after_field" xsi:type="string">vat_id</argument>
                </arguments>
            </block>
        </referenceBlock>
    </body>
</page>
```

- The block is rendered right after `after_field`, in that field's column. Several blocks after the
  same field appear in declaration order; `after_field` may also name another added field.
- Without `after_field`, or when that field is rendered nowhere, the block goes at the end of the right
  column.
- The merchant may also list `address_field_code` in either column: the block then takes that place.
- The block renders its own markup (`<div class="field …">`, the `name` of the field to save). The
  current address is available through `$block->getParentBlock()->getAddress()`. Saving the value is
  up to the module that adds the field.
- Children without `address_field_code` are not rendered, as in the core template.

## Limitations

- The address book form is only replaced while it still uses the core `customer_address_edit` block.
  A theme or module that sets another template on that block after this one wins.
- The name block (prefix, first name, middle name, last name, suffix) is a core widget rendered as one
  piece: its parts cannot be split.
- The two column legends stay the core ones ("Contact Information", "Address"), whatever they contain.
- The admin address form, the account creation form and multi-address checkout are not affected.
- A third-party module that replaces the whole checkout (one-step checkout, for instance) may not run
  its forms through the core `LayoutProcessor`.

## For developers

| Piece | Role |
|---|---|
| `Plugin/Checkout/LayoutProcessorPlugin` | `afterProcess` on `Magento\Checkout\Block\Checkout\LayoutProcessor`: checkout order |
| `Model/ConfigProvider` + mixins in `view/frontend/web/js/view/…` | "postcode before city" checkout templates |
| `view/frontend/layout/customer_address_form.xml` | address book template, set with `ifconfig` on the Enable setting |
| `ViewModel/AddressBookLayout` | ordered columns and placement of child blocks |

Unit tests: `vendor/bin/phpunit -c app/code/Maxcode/AddressFormat/dev/phpunit.xml` from the Magento
root (module in `app/code`).

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License and support

Free for any number of Magento installations that you own or operate. You receive the full source
code and may adapt it to your needs; redistribution is not allowed. See [LICENSE](LICENSE)
(free-module EULA).

Provided as is, **without support or update commitment**. For questions and paid services:
[ebusiness360.fr](https://www.ebusiness360.fr/contact/).
