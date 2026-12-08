<?php

/*
 * SAISCOM licence public keys trusted by the Licence page (key id => PEM public key, ECDSA P-256).
 * Only PUBLIC keys belong here; the private signing keys never leave SAISCOM.
 * Removing a key here makes every licence signed with it invalid (shown on the Licence page; data is never locked).
 * Keys whose id starts with LIC-TEST- are refused unless CSE_ALLOW_TEST_LICENCES=true (SAISCOM test installations only).
 *
 * DEVELOPMENT / TEST BUILD: the only key below is the SAISCOM TEST key. A production LIC-REL- key must be
 * added before any customer release.
 */
return [
    'LIC-TEST-20261208-e92535ab340f1a73' => <<<'PEM'
-----BEGIN PUBLIC KEY-----
MFkwEwYHKoZIzj0CAQYIKoZIzj0DAQcDQgAEzr6Mv4ah7b4PTkT0rJXlXN5fu7eQ
6wZ/g4MJmb1UKNUboTqoxHDsFn76Sel+dPYepZ8MhjdHbxUoV+5qB3k7/g==
-----END PUBLIC KEY-----
PEM,
];
