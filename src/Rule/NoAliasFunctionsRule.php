<?php

declare(strict_types=1);

namespace Sanis\MagoSymfony\Rule;

use Sanis\MagoSymfony\Syntax\AbstractFunctionCallRule;
use Sanis\MagoSymfony\Syntax\Arguments;
use Sanis\MagoSymfony\Syntax\GlobalFunctionCalls;
use Sanis\MagoSymfony\Syntax\Rewrite;

/**
 * PHP-CS-Fixer `no_alias_functions`: aliases such as `sizeof()` become the
 * function they stand for, from the sets Symfony uses: `@internal`, `@IMAP` and
 * `@pg`.
 *
 * Ported from `NoAliasFunctionsFixer` (MIT, see THIRD_PARTY_NOTICES.md).
 */
final class NoAliasFunctionsRule extends AbstractFunctionCallRule
{
    private const ALIASES = [
        'diskfreespace' => 'disk_free_space',
        'dns_check_record' => 'checkdnsrr',
        'dns_get_mx' => 'getmxrr',
        'session_commit' => 'session_write_close',
        'stream_register_wrapper' => 'stream_wrapper_register',
        'set_file_buffer' => 'stream_set_write_buffer',
        'socket_set_blocking' => 'stream_set_blocking',
        'socket_get_status' => 'stream_get_meta_data',
        'socket_set_timeout' => 'stream_set_timeout',
        'socket_getopt' => 'socket_get_option',
        'socket_setopt' => 'socket_set_option',
        'chop' => 'rtrim',
        'close' => 'closedir',
        'doubleval' => 'floatval',
        'fputs' => 'fwrite',
        'get_required_files' => 'get_included_files',
        'ini_alter' => 'ini_set',
        'is_double' => 'is_float',
        'is_integer' => 'is_int',
        'is_long' => 'is_int',
        'is_real' => 'is_float',
        'is_writeable' => 'is_writable',
        'join' => 'implode',
        'key_exists' => 'array_key_exists',
        'magic_quotes_runtime' => 'set_magic_quotes_runtime',
        'pos' => 'current',
        'show_source' => 'highlight_file',
        'sizeof' => 'count',
        'strchr' => 'strstr',
        'user_error' => 'trigger_error',
        'imap_create' => 'imap_createmailbox',
        'imap_fetchtext' => 'imap_body',
        'imap_header' => 'imap_headerinfo',
        'imap_listmailbox' => 'imap_list',
        'imap_listsubscribed' => 'imap_lsub',
        'imap_rename' => 'imap_renamemailbox',
        'imap_scan' => 'imap_listscan',
        'imap_scanmailbox' => 'imap_listscan',
        'pg_exec' => 'pg_query',
    ];

    protected function fixerName(): string
    {
        return 'no_alias_functions';
    }

    protected function name(): string
    {
        return 'No alias functions';
    }

    protected function message(): string
    {
        return 'Call a function by its own name, not by an alias.';
    }

    protected function fixes(GlobalFunctionCalls $calls): iterable
    {
        foreach ($calls->named(...array_keys(self::ALIASES)) as $call) {
            $function = self::ALIASES[$call->function];
            if (
                $calls->declaresGlobally($call->function, $function)
                || !$call->qualified
                && !$calls->reachesGlobal($call->name, $function)
                || Arguments::isAssignedByReference($calls->tokens, $call)
            ) {
                continue;
            }

            $rewrite = new Rewrite($calls->tokens);
            $rewrite->replace($call->name, ($call->qualified ? '\\' : '').$function);

            yield $call->name => $rewrite;
        }
    }
}
