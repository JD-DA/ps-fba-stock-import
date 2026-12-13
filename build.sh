#!/bin/sh
# Construit build/fbastockimport.zip, installable depuis « Modules > Ajouter un module ».
set -e
cd "$(dirname "$0")"
rm -rf build && mkdir -p build/fbastockimport
cp -r fbastockimport.php logo.png index.php classes controllers upgrade views build/fbastockimport/
(cd build && zip -qr fbastockimport.zip fbastockimport && rm -rf fbastockimport)
echo "build/fbastockimport.zip"
