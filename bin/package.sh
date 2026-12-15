#!/usr/bin/env bash
# Packs the working tree exactly as `git archive` packs a release (export-ignore applies), committed or not,
# so E2E tests what users unzip. Usage: bin/package.sh <output dir> <version>
set -o errexit -o nounset -o pipefail

output_dir=$(realpath "$1")
version=$2
bundle=GranamCzechVocativeBundle
repo_dir=$(git rev-parse --show-toplevel)

rm -rf "$output_dir/$bundle" "$output_dir/$bundle-$version.zip" "$output_dir/index"
mkdir -p "$output_dir"
export GIT_INDEX_FILE="$output_dir/index"
git -C "$repo_dir" add --all
tree=$(git -C "$repo_dir" write-tree)
rm "$GIT_INDEX_FILE"

git -C "$repo_dir" archive --worktree-attributes --format=zip --prefix="$bundle/" \
    --output="$output_dir/$bundle-$version.zip" "$tree"
unzip -q "$output_dir/$bundle-$version.zip" -d "$output_dir"
