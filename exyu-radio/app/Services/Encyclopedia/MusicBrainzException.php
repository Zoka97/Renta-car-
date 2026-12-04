<?php

namespace App\Services\Encyclopedia;

/** An expected MusicBrainz problem (not found, overloaded, offline) – logged on the queue item, not reported as a bug. */
class MusicBrainzException extends \RuntimeException {}
