<?php

declare(strict_types=1);

namespace VmEngine\Synapse\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The installed version of one module (see synapps:module:upgrade).
 *
 * @property int $id
 * @property string $module
 * @property string $version
 */
class SynapseModule extends Model
{
    protected $table = 'synapse_modules';

    protected $fillable = ['module', 'version'];
}
