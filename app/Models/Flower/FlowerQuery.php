<?php

declare(strict_types=1);

namespace App\Models\Flower;

use App\Models\Platform\Platform;
use App\Models\Region\Region;

/**
 * All SQL used by Flower. Table and column names come from the constants
 * of Flower / Region, never from plain strings.
 */
class FlowerQuery
{
    // SELECT
    public static string $GetAll    = "SELECT * FROM " . Flower::TABLE_LABEL . " ORDER BY " . Flower::ID_LABEL;
    public static string $GetBySlug = "SELECT * FROM " . Flower::TABLE_LABEL . " WHERE " . Flower::SLUG_LABEL . " = ?";

    // SEARCH conditions (the flowers table is aliased "f" in Search())
    public static string $WhereRegion =
    "EXISTS (SELECT 1 FROM " . Flower::FLOWER_REGION_TABLE_LABEL . " fr"
        . " JOIN " . Region::TABLE_LABEL . " r ON r." . Region::ID_LABEL . " = fr." . Flower::REGION_ID_LABEL
        . " WHERE fr." . Flower::FLOWER_ID_LABEL . " = f." . Flower::ID_LABEL
        . " AND r." . Region::NAME_LABEL . " = ?)";

    public static string $WhereEdible = "f." . Flower::EDIBLE_LABEL . " = ?";

    public static string $WhereTerm =
    "(f." . Flower::NAME_LABEL . " LIKE ?"
        . " OR f." . Flower::SCIENTIFIC_NAME_LABEL . " LIKE ?"
        . " OR f." . Flower::DESCRIPTION_LABEL . " LIKE ?)";

    /** Builds the search query from the WHERE conditions above (joined with AND). */
    public static function Search(array $conditions): string
    {
        return "SELECT f.* FROM " . Flower::TABLE_LABEL . " f"
            . ($conditions ? " WHERE " . implode(" AND ", $conditions) : "")
            . " ORDER BY f." . Flower::ID_LABEL;
    }

    /** The first $n flowers. $n is cast to int, so it is safe to put in LIMIT. */
    public static function GetFirst(int $n): string
    {
        return "SELECT * FROM " . Flower::TABLE_LABEL
            . " ORDER BY " . Flower::ID_LABEL . " ASC LIMIT " . max(1, $n);
    }

    /** The $n newest flowers, newest first. */
    public static function GetRecent(int $n): string
    {
        return "SELECT * FROM " . Flower::TABLE_LABEL
            . " ORDER BY " . Flower::ID_LABEL . " DESC LIMIT " . max(1, $n);
    }

    // RELATED DATA, loaded for several flowers at once: pass the number of flower ids.
    public static function GetRegionsByFlowerIds(int $count): string
    {
        return "SELECT fr." . Flower::FLOWER_ID_LABEL . ", r." . Region::NAME_LABEL
            . " FROM " . Flower::FLOWER_REGION_TABLE_LABEL . " fr"
            . " JOIN " . Region::TABLE_LABEL . " r ON r." . Region::ID_LABEL . " = fr." . Flower::REGION_ID_LABEL
            . " WHERE fr." . Flower::FLOWER_ID_LABEL . " IN (" . self::Placeholders($count) . ")"
            . " ORDER BY r." . Region::ID_LABEL;
    }

    public static function GetColorsByFlowerIds(int $count): string
    {
        return "SELECT " . Flower::FLOWER_ID_LABEL . ", " . Flower::COLOR_LABEL
            . " FROM " . Flower::FLOWER_COLORS_TABLE_LABEL
            . " WHERE " . Flower::FLOWER_ID_LABEL . " IN (" . self::Placeholders($count) . ")"
            . " ORDER BY " . Flower::SORT_ORDER_LABEL . ", " . Flower::ID_LABEL;
    }

    public static function GetImagesByFlowerIds(int $count): string
    {
        return "SELECT " . Flower::FLOWER_ID_LABEL . ", " . Flower::FILE_LABEL
            . " FROM " . Flower::FLOWER_IMAGES_TABLE_LABEL
            . " WHERE " . Flower::FLOWER_ID_LABEL . " IN (" . self::Placeholders($count) . ")"
            . " ORDER BY " . Flower::SORT_ORDER_LABEL . ", " . Flower::ID_LABEL;
    }

    public static function GetLinksByFlowerIds(int $count): string
    {
        return "SELECT fl." . Flower::FLOWER_ID_LABEL
            . ", p." . Platform::NAME_LABEL . " AS " . Flower::PLATFORM_LABEL
            . ", fl." . Flower::URL_LABEL
            . " FROM " . Flower::FLOWER_LINKS_TABLE_LABEL . " fl"
            . " JOIN " . Platform::TABLE_LABEL . " p ON p." . Platform::ID_LABEL . " = fl." . Flower::PLATFORM_ID_LABEL
            . " WHERE fl." . Flower::FLOWER_ID_LABEL . " IN (" . self::Placeholders($count) . ")"
            . " ORDER BY p." . Platform::ID_LABEL;
    }

    /** "?,?,?" for an IN (...) list. */
    private static function Placeholders(int $count): string
    {
        return implode(",", array_fill(0, max(1, $count), "?"));
    }

    // ADMIN: read
    public static string $GetById    = "SELECT * FROM " . Flower::TABLE_LABEL . " WHERE " . Flower::ID_LABEL . " = ?";
    public static string $SlugExists = "SELECT 1 FROM " . Flower::TABLE_LABEL . " WHERE " . Flower::SLUG_LABEL . " = ?";

    // ADMIN: write
    public static string $Insert = "INSERT INTO " . Flower::TABLE_LABEL . " ("
        . Flower::SLUG_LABEL . ", " . Flower::NAME_LABEL . ", " . Flower::SCIENTIFIC_NAME_LABEL . ", "
        . Flower::DESCRIPTION_LABEL . ", " . Flower::BENEFITS_LABEL . ", " . Flower::EDIBLE_LABEL . ", "
        . Flower::SEASON_LABEL . ", " . Flower::LOCATION_LABEL
        . ") VALUES (?, ?, ?, ?, ?, ?, ?, ?) RETURNING " . Flower::ID_LABEL;

    public static string $Update = "UPDATE " . Flower::TABLE_LABEL . " SET "
        . Flower::NAME_LABEL . " = ?, " . Flower::SCIENTIFIC_NAME_LABEL . " = ?, "
        . Flower::DESCRIPTION_LABEL . " = ?, " . Flower::BENEFITS_LABEL . " = ?, "
        . Flower::EDIBLE_LABEL . " = ?, " . Flower::SEASON_LABEL . " = ?, "
        . Flower::LOCATION_LABEL . " = ?, " . Flower::UPDATED_AT_LABEL . " = NOW()"
        . " WHERE " . Flower::ID_LABEL . " = ?";

    public static string $Delete = "DELETE FROM " . Flower::TABLE_LABEL . " WHERE " . Flower::ID_LABEL . " = ?";

    public static string $InsertRegionLink = "INSERT INTO " . Flower::FLOWER_REGION_TABLE_LABEL
        . " (" . Flower::FLOWER_ID_LABEL . ", " . Flower::REGION_ID_LABEL . ") VALUES (?, ?)";

    public static string $InsertColor = "INSERT INTO " . Flower::FLOWER_COLORS_TABLE_LABEL
        . " (" . Flower::FLOWER_ID_LABEL . ", " . Flower::COLOR_LABEL . ", " . Flower::SORT_ORDER_LABEL . ") VALUES (?, ?, ?)";

    public static string $InsertImage = "INSERT INTO " . Flower::FLOWER_IMAGES_TABLE_LABEL
        . " (" . Flower::FLOWER_ID_LABEL . ", " . Flower::FILE_LABEL . ", " . Flower::SORT_ORDER_LABEL
        . ", " . Flower::ADDED_BY_LABEL . ") VALUES (?, ?, ?, ?)";   // one author per image

    public static string $InsertLink = "INSERT INTO " . Flower::FLOWER_LINKS_TABLE_LABEL
        . " (" . Flower::FLOWER_ID_LABEL . ", " . Flower::PLATFORM_ID_LABEL . ", " . Flower::URL_LABEL . ") VALUES (?, ?, ?)";

    public static string $DeleteLinkByPlatform = "DELETE FROM " . Flower::FLOWER_LINKS_TABLE_LABEL
        . " WHERE " . Flower::FLOWER_ID_LABEL . " = ? AND " . Flower::PLATFORM_LABEL . " = ?";

    /** DELETE all rows of a related table for one flower. Pass one of the Flower::*_TABLE_LABEL constants. */
    public static function DeleteByFlowerId(string $table): string
    {
        return "DELETE FROM " . $table . " WHERE " . Flower::FLOWER_ID_LABEL . " = ?";
    }

    public static string $DeleteImage = "DELETE FROM " . Flower::FLOWER_IMAGES_TABLE_LABEL
        . " WHERE " . Flower::FLOWER_ID_LABEL . " = ? AND " . Flower::FILE_LABEL . " = ?";

    public static string $UpdateImageAuthor = "UPDATE " . Flower::FLOWER_IMAGES_TABLE_LABEL
        . " SET " . Flower::ADDED_BY_LABEL . " = ? WHERE " . Flower::FLOWER_ID_LABEL . " = ? AND " . Flower::FILE_LABEL . " = ?";

    // ADMIN: who added each image (kept out of hydrate() so the public API does not expose it)
    public static string $GetImageAuthorsByFlowerId = "SELECT " . Flower::FILE_LABEL . ", " . Flower::ADDED_BY_LABEL
        . " FROM " . Flower::FLOWER_IMAGES_TABLE_LABEL . " WHERE " . Flower::FLOWER_ID_LABEL . " = ?"
        . " ORDER BY " . Flower::SORT_ORDER_LABEL . ", " . Flower::ID_LABEL;

    public static string $NextImageOrder = "SELECT COALESCE(MAX(" . Flower::SORT_ORDER_LABEL . "), -1) + 1 FROM "
        . Flower::FLOWER_IMAGES_TABLE_LABEL . " WHERE " . Flower::FLOWER_ID_LABEL . " = ?";
}
