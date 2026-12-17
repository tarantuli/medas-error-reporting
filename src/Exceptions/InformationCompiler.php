<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\ErrorReporting\Exceptions;

use Medas\ErrorReporting\InformationCompilers\ExceptionCompiler;

/**
 * @deprecated Use ExceptionCompiler or RequestCompiler from InformationCompilers\ instead.
 */
readonly class InformationCompiler extends ExceptionCompiler
{
}
