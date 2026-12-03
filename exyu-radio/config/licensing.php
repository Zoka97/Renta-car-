<?php

/*
| Licence trust anchor.
|
| These two values are written into the release package by build/release.sh
| (EXYU_LICENSE_SERVER / EXYU_LICENSE_PUBLIC_KEY or the issuer key of the
| building installation). They are deliberately NOT read from .env: a licence
| server and key chosen by the installation itself would make the check meaningless.
|
| Empty values = a package without an embedded licence server (the owner's own
| build): the owner can start the Licensing Manager (issuer) on this installation.
*/

return [
    'server' => '',
    'public_key' => '',

    // Days the installation keeps working when the licence server cannot be reached.
    'grace_days' => 14,

    // Issuer key file (Licensing Manager). Default: storage/app/licensing/issuer.key
    'issuer_key' => null,
];
