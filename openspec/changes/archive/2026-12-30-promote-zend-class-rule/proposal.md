# Proposal

## Why

Round 23 left U-LIB-01 experimental: 30 graded findings, all correct, but an impact share of 47 %, one verdict below the line. It had no private stores, whose themes and custom modules use Zend Framework 1 on storefront pages. On two of seven such stores the rule was also silent about a template that calls `\Zend_Json::encode()`.

| Source | Level | What it says |
|---|---|---|
| [composer.json at 2.4.6#L75-L77](https://github.com/magento/magento2/blob/d846142a3ab8b49597dfb8bd7508d875efdab19a/composer.json#L75-L77) | B | Only `magento/zend-cache`, `zend-db` and `zend-pdf` remain of Zend Framework 1. |

## What Changes

- A package that is installed only because Magento requires it no longer keeps a dropped library, and a project named `magento/project-*-edition` keeps what its own `composer.json` requires.
- Calibration round 24 on seven private stores. With round 23, U-LIB-01 has 96 graded findings, all correct, and an impact share of 57 %, so it joins the default set at `error`.

**This can change a CI result:** on a project on Magento 2.4.6 or later, or with such a `--target-version`.
