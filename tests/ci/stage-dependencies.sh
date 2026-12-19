#!/bin/sh
set -eu

package_dir=$(CDPATH='' cd -- "$(dirname -- "$0")/../.." && pwd)
BEEHIVE_TEST_DEPENDENCIES=$(mktemp -d)
export BEEHIVE_TEST_DEPENDENCIES
trap 'rm -rf -- "$BEEHIVE_TEST_DEPENDENCIES"' EXIT

while read -r name commit; do
    target="$BEEHIVE_TEST_DEPENDENCIES/$name"
    git init -q "$target"
    git -C "$target" fetch -q --depth=1 "https://github.com/vnrlabs/beehive-$name.git" "$commit"
    git -C "$target" checkout -q --detach FETCH_HEAD
    test "$(git -C "$target" rev-parse HEAD)" = "$commit"
done <<'DEPENDENCIES'
platform-audit-laravel b67c9dec38e2f35df8fc41be5b8f594559db889b
platform-contracts 295a6744006efc81a95c3b33a3b107703f13efe9
platform-foundation 229498c7bd2bd6b0597e2f9d1e1ef561aefa1f28
platform-hook-contracts 8b41845d464030af61bccea9d12337cbda9b7ec4
sample-tasks e04a284b40413b5a48ef082df9e929ac3a49b31b
ui-shell c1fbddcfbf21321278cc67df72bd2eab403fb1b1
user-management 42fc192939ae6b9f56b85137697ec08093fb643b
DEPENDENCIES

composer --working-dir="$package_dir" test
