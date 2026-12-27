#!/usr/bin/env bash

WORKING_DIR="$(dirname "$(dirname "$(realpath "$0")")")"
cd "${WORKING_DIR}" || exit $?

for doctrine_dbal in '3.6.*' '^3.0' '4.0.*' '^4.0 <4.3' '^4.0'; do
  for doctrine_orm in '2.15.*' '^2.15' '3.0.*' '^3.0'; do
    for doctrine_persistence in '3.1.*' '^3.1' '^4.0'; do
      composer update \
        --with "doctrine/dbal:${doctrine_dbal}" \
        --with "doctrine/orm:${doctrine_orm}" \
        --with "doctrine/persistence:${doctrine_persistence}" \
        --with-all-dependencies || continue
      composer run checks || exit $?
    done
  done
done
