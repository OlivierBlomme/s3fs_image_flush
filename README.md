# S3FS Image Flush

Provides working image style flush functionality for S3fs, working around a bug in Drupal 10.5.x.

## Problem

Drupal 10.5.x has a bug where `FileSystem::deleteRecursive()` fails with remote stream wrappers like S3fs because it calls `realpath()` which returns `FALSE` for remote URIs. This breaks the standard `drush image-flush` command when using S3 for file storage.

## Solution

This module provides an alternative command that works correctly with S3fs by deleting files individually instead of using the broken `deleteRecursive()` method.

## Installation

1. Copy this module to `modules/custom/s3fs_image_flush`
2. Enable: `drush en s3fs_image_flush`

## Usage

Interactive mode (select from list):
```bash
drush isf3
```

Flush specific style:
```bash
drush isf3 medium
drush isf3 thumbnail
```

Flush all styles:
```bash
drush isf3 all
```

## How it works

Instead of using Drupal's broken `deleteRecursive()`:
1. Queries the s3fs_file table for derivative files
2. Deletes each file individually using `unlink()`
3. Cleans up metadata records
4. Keeps directory structure intact (just like core image-flush)

## Status

This is a temporary workaround until the core bug is fixed. See [Drupal core issue TBD].

## Behavior

Exactly replicates `drush image-flush` (drush if):
- Deletes all derivative files for the style
- Keeps directory structure in place
- Clears render cache
- Derivatives regenerate on-demand

## Requirements

- Drupal 10.5+
- S3fs module
