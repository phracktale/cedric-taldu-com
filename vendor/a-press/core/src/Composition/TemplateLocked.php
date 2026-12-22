<?php

declare(strict_types=1);

namespace APress\Core\Composition;

use DomainException;

/**
 * Action interdite dans l'état de la template. Le message s'adresse à l'administrateur.
 */
final class TemplateLocked extends DomainException
{
}
