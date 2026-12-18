<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

use VmEngine\SynAuth\Facades\SynAuthExtension;

/**
 * HasExtensibleFields Trait
 *
 * Automatically merges extension fields into the User model.
 * Handles fillable, hidden, and casts attributes from registered extensions.
 */
trait HasExtensibleFields
{
    /**
     * Initialize the HasExtensibleFields trait for an instance.
     * This is called automatically by Laravel when the model is instantiated.
     */
    protected function initializeHasExtensibleFields(): void
    {
        // Merge fillable fields from extensions
        $this->fillable = array_merge(
            $this->fillable,
            SynAuthExtension::getFillableFields()
        );

        // Merge hidden fields from extensions
        $this->hidden = array_merge(
            $this->hidden,
            SynAuthExtension::getHiddenFields()
        );
    }

    /**
     * Get the casts array.
     * Merges parent casts with extension field casts.
     */
    protected function casts(): array
    {
        return array_merge(
            parent::casts(),
            SynAuthExtension::getFieldCasts()
        );
    }
}
