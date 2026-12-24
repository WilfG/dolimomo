# DOLIMOMO FOR [DOLIBARR ERP & CRM](https://www.dolibarr.org)

## Features

FedaPay invoice checkout integration for the SellYourSaas central Dolibarr instance.

The first increment supports XOF and GNF transactions. SellYourSaas remains responsible for recurring invoice generation and SaaS lifecycle rules; FedaPay does not provide reusable payment tokens for automatic subscription debits.

<!--
![Screenshot dolimomo](img/screenshot_dolimomo.png?raw=true "DoliMoMo"){imgmd}
-->

Other external modules are available on [Dolistore.com](https://www.dolistore.com).

## Translations

Translations can be completed manually by editing files in the module directories under `langs`.

<!--
This module contains also a sample configuration for Transifex, under the hidden directory [.tx](.tx), so it is possible to manage translation using this service.

For more information, see the [translator's documentation](https://wiki.dolibarr.org/index.php/Translator_documentation).

There is a [Transifex project](https://transifex.com/projects/p/dolibarr-module-template) for this module.
-->


## Installation

Prerequisites: You must have Dolibarr ERP & CRM software installed. You can download it from [Dolistore.org](https://www.dolibarr.org).
You can also get a ready-to-use instance in the cloud from https://saas.dolibarr.org


### From the ZIP file and GUI interface

If the module is a ready-to-deploy zip file, so with a name `module_xxx-version.zip` (e.g., when downloading it from a marketplace like [Dolistore](https://www.dolistore.com)),
go to menu `Home> Setup> Modules> Deploy external module` and upload the zip file.

<!--

Note: If this screen tells you that there is no "custom" directory, check that your setup is correct:

- In your Dolibarr installation directory, edit the `htdocs/conf/conf.php` file and check that following lines are not commented:

    ```php
    //$dolibarr_main_url_root_alt ...
    //$dolibarr_main_document_root_alt ...
    ```

- Uncomment them if necessary (delete the leading `//`) and assign the proper value according to your Dolibarr installation

    For example :

    - UNIX:
        ```php
        $dolibarr_main_url_root_alt = '/custom';
        $dolibarr_main_document_root_alt = '/var/www/Dolibarr/htdocs/custom';
        ```

    - Windows:
        ```php
        $dolibarr_main_url_root_alt = '/custom';
        $dolibarr_main_document_root_alt = 'C:/My Web Sites/Dolibarr/htdocs/custom';
        ```
-->

<!--

### From a GIT repository

Clone the repository in `$dolibarr_main_document_root_alt/dolimomo`

```shell
cd ....../custom
git clone git@github.com:gitlogin/dolimomo.git dolimomo
```

-->

### Final steps

Using your browser:

  - Log into Dolibarr as a super-administrator
  - Go to "Setup"> "Modules"
  - You should now be able to find and enable the module

### FedaPay sandbox setup

- Configure the sandbox API secret and webhook signing secret in the DoliMoMo setup page.
- Keep production mode disabled while testing.
- Configure the FedaPay sandbox webhook endpoint as `https://your-host/custom/dolimomo/public/fedapay_ipn.php?dolimomo_env=test` (include the Dolibarr URL root if it is installed in a subdirectory).
- Configure a separate live webhook endpoint as `https://your-host/custom/dolimomo/public/fedapay_ipn.php?dolimomo_env=live`; use the signing secret generated for that exact endpoint in the live webhook-key setting.
- Subscribe to transaction events. The webhook signature is checked and the transaction is retrieved again from FedaPay before its local status is updated.
- The public invoice payment flow also retrieves the transaction from FedaPay before Dolibarr records the payment.

The webhook currently synchronizes transaction status only. If a payer completes payment but never returns to the Dolibarr payment page, automated accounting reconciliation is not part of this increment yet.

On the SellYourSaas customer dashboard, FedaPay is offered as a one-time option for each already-issued unpaid invoice. It does not store a reusable payment method and therefore does not replace recurring invoice generation or create automatic recurring debits.



## Licenses

### Main code

GPLv3 or (at your option) any later version. See file COPYING for more information.

### Documentation

All texts and readme's are licensed under [GFDL](https://www.gnu.org/licenses/fdl-1.3.en.html).
