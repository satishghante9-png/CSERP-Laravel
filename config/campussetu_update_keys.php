<?php

/*
 * SAISCOM release public keys trusted by the Software Updates tab (key id => PEM public key).
 * Only PUBLIC keys belong here; the private signing keys never leave SAISCOM.
 * This file is changed only by a signed SAISCOM release. A customer (release-channel) build refuses TEST keys.
 *
 * DEVELOPMENT / TEST BUILD: the only key below is the SAISCOM TEST key. It must be replaced by the
 * production REL- key before any customer release (H2_UPDATE_SECURITY_CHECKLIST.md B9/B10).
 */
return [
    'TEST-20261208-45d258b441025ecd' => <<<'PEM'
-----BEGIN PUBLIC KEY-----
MIIBojANBgkqhkiG9w0BAQEFAAOCAY8AMIIBigKCAYEA4XLkZ+11MDOEw40HP3lL
bzeQNK/bDx5zwbYozQ/c6Ka1Vy31bHGvv+hcj7s4qDnmd48QY7Gv1REhZ/tD103u
IVDeJh8JensuE2366WfY5plNH5ylgzVPhf4ILKLm5ynMbZcVXj3MkYonpISH8/N7
1+jLPe0fDPUCI8tVGOxgLldJfazYGxq7ehYd1MdIL6H1fCYLn2Gzbz5+SHLsj7e+
tqVN6Xm6ijNgzZNp4w+44phS9VpzJYJ7Ok/YmoxGOlc/r5Og4LekYreypOf1kIaj
Na77YdNniiGrx69+yDTzkgHjytn5yDYRpdevPxFi0iPNuxs/1uvpu0XRON3W1xTx
/zUY8A87ngHa95yHm3xMh8b5fFGxEGpvaLg+zlbSQyiGgbXsRgouNKG72w4LRUSP
0nXE6g4MDSS7nY+U4uGoV0SiccJSZD+qtRsFVLX9X2V7OV1LbPtknBbFjIozta4B
PGSKpiQHKcYhTKlOwpdFLjzouhIXd3MA16BRf2mpDzC5AgMBAAE=
-----END PUBLIC KEY-----
PEM,
];
