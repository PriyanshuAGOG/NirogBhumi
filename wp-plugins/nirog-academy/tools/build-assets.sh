#!/usr/bin/env bash
# Rebuilds the minified participant files after editing academy.js, study.js,
# book3d.js or academy.css. Needs Node.js. The plugin serves the .min files
# unless WordPress's SCRIPT_DEBUG is on.
set -euo pipefail
cd "$(dirname "$0")/.."
npx --yes terser@5.36.0 assets/js/academy.js --compress --mangle --comments false -o assets/js/academy.min.js
npx --yes terser@5.36.0 assets/js/study.js --compress --mangle --comments false -o assets/js/study.min.js
npx --yes terser@5.36.0 assets/js/book3d.js --module --compress --mangle --comments '/@license|three/' -o assets/js/book3d.min.js
npx --yes csso-cli@4.0.2 assets/css/academy.css -o assets/css/academy.min.css
echo "Minified files rebuilt."
