#!/usr/bin/env bash
# Temporary: isolates how this PHP build answers after a fatal error, without any skeleton code.
d="$(mktemp -d)"; port=8900
probe() {
    port=$((port + 1)); mkdir -p "$d/$port"; printf '%s' "$2" > "$d/$port/index.php"; shift_args="${3:-}"
    # shellcheck disable=SC2086
    php $shift_args -S "127.0.0.1:$port" -t "$d/$port" > "$d/$port.log" 2>&1 & pid=$!
    sleep 1; body="$(curl -si "http://127.0.0.1:$port/" | tr -d '\r' | grep -E '^HTTP|END|Fatal' | tr '\n' '|')"
    if kill -0 "$pid" 2>/dev/null; then alive=alive; else wait "$pid"; alive="dead($?)"; fi
    echo "[$1] $alive $body"; grep -i fatal "$d/$port.log" | head -2; kill "$pid" 2>/dev/null
}
oom='ini_set("memory_limit",(string)(memory_get_usage(true)+4194304)); $a=[]; while(true){$a[]=str_repeat("x",100);}'
off='ini_set("display_errors","0"); ini_set("log_errors","1");'
end='register_shutdown_function(function(){ header("X-A: b", true, 500); echo "END"; });'
probe plain "<?php $oom"
probe plain-n "<?php $oom" "-n"
probe off "<?php $off $oom"
probe off-shutdown "<?php $off $end $oom"
probe off-shutdown-n "<?php $off $end $oom" "-n"
probe ob "<?php $off $end ob_start(); echo 1; $oom"
probe ob-n "<?php $off $end ob_start(); echo 1; $oom" "-n"
probe emptylog "<?php $off $end $oom" "-d error_log= -d display_errors=1"
probe compile "<?php $off $end eval('class A{} class A{}');"
probe fixedlimit "<?php $off $end \$a=[]; while(true){\$a[]=str_repeat('x',100);}" "-d memory_limit=8M"
php -i | grep -E "^(memory_limit|error_log|display_errors|output_buffering|opcache.jit|opcache.enable_cli|html_errors) |Loaded Conf"
