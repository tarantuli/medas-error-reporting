<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\ErrorReporting;

/**
 * Exceptions marked with this interface are left out of the reports: ExceptionLogger doesn't write
 * a log file for them and ExceptionMailer doesn't mail them, whatever log-bad-requests and
 * e-mail-bad-requests say. Other handlers, like the one answering the request, still get them.
 *
 * For exceptions that describe an expected situation rather than a fault, so a report would only
 * be noise.
 *
 * Examples:
 *
 * - A player that isn't running, when the client already tells the user to start it
 * - A third-party authorization that expired, when the client already offers to renew it
 */
interface NotReported
{
}
