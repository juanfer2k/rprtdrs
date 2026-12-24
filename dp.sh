#!/bin/bash
set -euo pipefail

# ── Configuración ─────────────────────────────────────────────────────────────
DEPLOY_DIR="/home2/elcerrit/public_html/rprtdrs"
REPO_URL="git@github.com:tiparamedicceo/rprtdrs.git"
BRANCH="master"
TMP_DIR="$(mktemp -d /tmp/rprtdrs_deploy.XXXXXX)"
CONEX_BAK="$(mktemp /tmp/rprtdrs_conex.XXXXXX.php)"
DRY_RUN=0
[ "${1:-}" = "--dry-run" ] && DRY_RUN=1

cleanup() {
    rm -rf "$TMP_DIR"
    rm -f "$CONEX_BAK"
}
trap cleanup EXIT

echo "🚀 Iniciando despliegue$([ "$DRY_RUN" -eq 1 ] && echo ' (DRY RUN)')..."
echo "📍 Destino : $DEPLOY_DIR"
echo "🔗 Repo    : $REPO_URL  (rama: $BRANCH)"

# ── 0. Verificar destino ──────────────────────────────────────────────────────
if [ ! -d "$DEPLOY_DIR" ]; then
    echo "❌ El destino no existe: $DEPLOY_DIR"
    echo "   Este script debe ejecutarse en el servidor de producción."
    exit 1
fi

# ── 1. Preservar conex.php (vive solo en el servidor) ─────────────────────────
CONEX_SRC="$DEPLOY_DIR/conex.php"
if [ -f "$CONEX_SRC" ]; then
    cp "$CONEX_SRC" "$CONEX_BAK"
    echo "💾 conex.php respaldado temporalmente."
else
    echo "⚠️  conex.php no encontrado en $DEPLOY_DIR — recuerda subirlo por FTP."
fi

# ── 2. Clonar repo en directorio temporal ────────────────────────────────────
echo "📥 Clonando rama $BRANCH..."
if ! git clone --depth 1 --branch "$BRANCH" "$REPO_URL" "$TMP_DIR" 2>&1; then
    echo "❌ Error al clonar. Verifica la clave SSH y la URL del repositorio."
    exit 1
fi

COMMIT=$(git -C "$TMP_DIR" log --oneline -1)
echo "✅ Commit: $COMMIT"

# ── 3. Validar PHP antes de tocar producción ──────────────────────────────────
if command -v php >/dev/null 2>&1; then
    echo "🧪 Validando sintaxis PHP..."
    LINT_LIST="$(mktemp /tmp/rprtdrs_lint.XXXXXX)"
    find "$TMP_DIR/www" -name '*.php' -print > "$LINT_LIST"
    while IFS= read -r file; do
        if ! php -l "$file" >/dev/null 2>&1; then
            echo "❌ Error de sintaxis en: $file"
            php -l "$file" || true
            rm -f "$LINT_LIST"
            exit 1
        fi
    done < "$LINT_LIST"
    rm -f "$LINT_LIST"
    echo "✅ Sintaxis PHP correcta."
else
    echo "⚠️  PHP no disponible; se omite la validación de sintaxis."
fi

# ── 4. Sincronizar www/ → destino ────────────────────────────────────────────
RSYNC_ARGS=(
    -a --delete --ignore-errors
    --exclude='.git'
    --exclude='conex.php'
    --exclude='conex.local.php'
    --exclude='uploads'
    --exclude='error_log'
    --exclude='debug_log.txt'
    --exclude='*.tmp'
)
[ "$DRY_RUN" -eq 1 ] && RSYNC_ARGS+=(--dry-run --itemize-changes)

echo "📂 Sincronizando archivos..."
rsync "${RSYNC_ARGS[@]}" "$TMP_DIR/www/" "$DEPLOY_DIR/"
echo "✅ Archivos sincronizados."

if [ "$DRY_RUN" -eq 1 ]; then
    echo "🔎 Dry run completado; no se modificó el servidor."
    exit 0
fi

# ── 5. Eliminar www/ del destino (no debe ser accesible como URL) ────────────
rm -rf "$DEPLOY_DIR/www" && echo "🗑  www/ eliminado del destino."

# ── 6. Restaurar conex.php ───────────────────────────────────────────────────
if [ -s "$CONEX_BAK" ]; then
    cp "$CONEX_BAK" "$CONEX_SRC"
    echo "✅ conex.php restaurado."
fi

# ── 7. uploads/ + protección contra ejecución ────────────────────────────────
mkdir -p "$DEPLOY_DIR/uploads"
cat > "$DEPLOY_DIR/uploads/.htaccess" <<'HTACCESS'
RemoveHandler .php .phtml .php3 .php4 .php5 .php7 .php8 .phar .cgi .pl .py .sh
RemoveType .php .phtml .php3 .php4 .php5 .php7 .php8 .phar .cgi .pl .py .sh
<FilesMatch "\.(php|phtml|php[0-9]|phar|pl|py|cgi|sh|htaccess)$">
    Require all denied
</FilesMatch>
<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
</IfModule>
HTACCESS

# ── 8. Permisos ─────────────────────────────────────────────────────────────
echo "🔐 Ajustando permisos..."
find "$DEPLOY_DIR" -maxdepth 4 -not -path '*/.git/*' -type d -exec chmod 755 {} \; 2>/dev/null || true
find "$DEPLOY_DIR" -maxdepth 4 -not -path '*/.git/*' \( -name 'conex.php' -o -name 'conex.local.php' \) -exec chmod 640 {} \; 2>/dev/null || true
find "$DEPLOY_DIR" -maxdepth 4 -not -path '*/.git/*' -type f ! -name 'conex.php' ! -name 'conex.local.php' -exec chmod 644 {} \; 2>/dev/null || true
[ -f "$DEPLOY_DIR/error_log" ] && chmod 640 "$DEPLOY_DIR/error_log" || true
chmod 755 "$DEPLOY_DIR/uploads" 2>/dev/null || true

echo ""
echo "✅ Despliegue completado."
echo "📍 Ruta: $DEPLOY_DIR"
