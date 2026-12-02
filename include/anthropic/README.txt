Claude AI tab - Anthropic PHP library
=====================================

The "Claude AI" tab on tickets (Modern look) uses the official Anthropic PHP SDK.
It is loaded from include/anthropic/vendor/autoload.php. Install it once on the
server (needs Composer, https://getcomposer.org):

    cd /home/claude/ost-old/include/anthropic
    composer install --no-dev

then deploy (ost-old-deploy.sh) and, in Admin Panel > Settings > Modern features,
paste the Anthropic API key and tick "Turn on the Claude AI tab".

vendor/ is not committed to git (see .gitignore); it is re-created by the command above.
The nginx config must not serve include/ (it already denies it).
