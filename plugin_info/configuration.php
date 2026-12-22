<?php
/* This file is part of Jeedom.
 *
 * Jeedom is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Jeedom is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
 */

/* Plugin JeeConsoAPI - Aldarande */

require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';
include_file('core', 'authentification', 'php');
/* Garde d'accès — le panneau de configuration est réservé aux administrateurs.
 *
 * Deux pièges évités ici :
 *  - `include_file('desktop', '404', 'php')` : desktop/php/404.php n'existe pas
 *    en Jeedom 4.6.1, include_file() lèverait « Fichier introuvable ».
 *  - `throw` : contrairement à la branche `modal`, la branche `configure`
 *    d'index.php (l.73-75) n'est PAS entourée d'un try/catch. Une exception
 *    ici n'est donc rattrapée par personne et produit un HTTP 500 avec une
 *    fatale dans log/http.error à chaque accès direct au fichier.
 *
 * `return` au niveau racine est valide aussi bien dans un fichier inclus (il
 * interrompt l'inclusion et rend la main à index.php) que dans un script appelé
 * directement (il termine l'exécution). Aucun contenu n'est servi dans les deux cas.
 */
if (!isConnect('admin')) {
    if (!headers_sent()) {
        http_response_code(401);
    }
    echo '<div class="alert alert-danger">{{401 - Accès non autorisé}}</div>';
    return;
}
?>

<form class="form-horizontal">
    <fieldset>

        <legend><i class="fas fa-clock"></i> {{Fenêtre d'appel quotidienne}}</legend>

        <div class="alert alert-info">
            {{Conso API impose un maximum d'un cycle d'appel par jour et par compteur, et ses
            quotas Enedis sont PARTAGÉS entre tous les utilisateurs du service. Le plugin tire
            donc au hasard un horaire dans la fenêtre ci-dessous, afin que les installations
            ne se présentent jamais toutes en même temps.}}
        </div>
        <div class="alert alert-warning">
            {{Ne descendez la fenêtre avant 8h que si vous savez que vos données arrivent plus
            tôt. Enedis publie généralement vers 8h : appeler avant, c'est une requête perdue
            suivie d'un nouvel essai, soit deux appels pour rien — multipliés par tout le parc
            installé. Le plugin apprend de lui-même l'heure à partir de laquelle vos données
            sont réellement disponibles et ne tire jamais en dessous.}}
        </div>

        <div class="form-group">
            <label class="col-sm-4 control-label">
                {{Début de la fenêtre du matin}}
                <sup><i class="fas fa-question-circle tooltips" title="{{Heure la plus tôt à laquelle un appel peut avoir lieu. Défaut : 8, car Enedis publie rarement avant. Descendre cette valeur génère surtout des requêtes perdues.}}"></i></sup>
            </label>
            <div class="col-sm-2">
                <input type="number" min="0" max="23" step="1"
                       class="configKey form-control" data-l1key="morning_start"
                       placeholder="8"/>
            </div>
        </div>

        <div class="form-group">
            <label class="col-sm-4 control-label">
                {{Fin de la fenêtre du matin}}
                <sup><i class="fas fa-question-circle tooltips" title="{{Heure limite de la fenêtre matinale (exclue). Défaut : 10.}}"></i></sup>
            </label>
            <div class="col-sm-2">
                <input type="number" min="1" max="23" step="1"
                       class="configKey form-control" data-l1key="morning_end"
                       placeholder="10"/>
            </div>
        </div>

        <div class="form-group">
            <label class="col-sm-4 control-label">
                {{Heure du nouvel essai de l'après-midi}}
                <sup><i class="fas fa-question-circle tooltips" title="{{Heure à partir de laquelle le plugin retente si les données de la veille n'étaient pas encore disponibles le matin. Défaut : 14.}}"></i></sup>
            </label>
            <div class="col-sm-2">
                <input type="number" min="10" max="23" step="1"
                       class="configKey form-control" data-l1key="afternoon_retry"
                       placeholder="14"/>
            </div>
        </div>

        <div class="form-group">
            <label class="col-sm-4 control-label">
                {{Étalement du rattrapage de l'après-midi (heures)}}
                <sup><i class="fas fa-question-circle tooltips" title="{{Largeur de la fenêtre du nouvel essai. Un retard de publication chez Enedis touche tout le parc le même matin : si tous les plugins retentaient dans la même demi-heure, on fabriquerait la pointe qu'on cherche à éviter. Défaut : 3 heures.}}"></i></sup>
            </label>
            <div class="col-sm-2">
                <input type="number" min="1" max="8" step="1"
                       class="configKey form-control" data-l1key="afternoon_spread"
                       placeholder="3"/>
            </div>
        </div>

        <div class="form-group">
            <label class="col-sm-4 control-label">
                {{Appels maximum par jour et par compteur}}
                <sup><i class="fas fa-question-circle tooltips" title="{{Plafond dur. Une fois atteint, plus aucun appel n'est émis jusqu'au lendemain, quelle que soit la situation. Défaut : 3.}}"></i></sup>
            </label>
            <div class="col-sm-2">
                <input type="number" min="1" max="5" step="1"
                       class="configKey form-control" data-l1key="max_attempts"
                       placeholder="3"/>
            </div>
        </div>

        <legend><i class="fas fa-heart"></i> {{Soutenir le développement}}</legend>

        <div class="form-group">
            <div class="col-sm-12">
                <p style="margin-bottom:10px;">
                    {{JeeConsoAPI est gratuit et open-source. Un don aide à financer le
                    développement, les tests et les mises à jour.}}
                </p>
                <a href="https://ko-fi.com/aldarande" target="_blank" rel="noopener noreferrer"
                   class="btn btn-sm" style="background:#FF5E5B;color:#fff;margin-right:6px;">
                    <i class="fas fa-mug-hot"></i> {{Ko-fi}}
                </a>
                <a href="https://github.com/sponsors/Aldarande" target="_blank" rel="noopener noreferrer"
                   class="btn btn-sm" style="background:#ea4aaa;color:#fff;margin-right:6px;">
                    <i class="fab fa-github"></i> {{GitHub Sponsors}}
                </a>
                <a href="https://liberapay.com/Aldarande/donate" target="_blank" rel="noopener noreferrer"
                   class="btn btn-sm" style="background:#F6C915;color:#333;">
                    <i class="fas fa-hand-holding-heart"></i> {{Liberapay}}
                </a>
                <p style="margin-top:12px;font-size:0.9em;color:#888;">
                    {{Merci également à Boris K. pour Conso API, sans qui ce plugin n'existerait pas.}}
                    <a href="https://conso.boris.sh" target="_blank" rel="noopener noreferrer">conso.boris.sh</a>
                </p>
            </div>
        </div>

    </fieldset>
</form>

<?php
/* Version du plugin dans le cadre « État ».
 * Le core y écrit la date de la source (Market, GitHub), puis charge cette page : on remplace la date par
 * `pluginVersion` de l'info.json, suivi de « (beta) » hors canal stable. La date reste en infobulle.
 * Affichage seul : la version enregistrée par le core (update::localVersion) doit rester une date, car il la
 * compare à celle du Market pour détecter les mises à jour. */
call_user_func(function () {
  $info = json_decode((string) @file_get_contents(dirname(__FILE__) . '/info.json'), true);
  if (empty($info['id']) || empty($info['pluginVersion'])) {
    return;
  }
  $version = (string) $info['pluginVersion'];
  // Canal d'installation : « stable » ou « beta » depuis le Market, nom de la branche depuis GitHub.
  $update = update::byTypeAndLogicalId('plugin', $info['id']);
  $canal = is_object($update) ? (string) $update->getConfiguration('version') : '';
  if (!in_array($canal, array('', 'stable', 'master', 'main'), true)) {
    $version .= ' (beta)';
  }
?>
<script>
(function (version) {
  var racine = (document.currentScript && document.currentScript.closest('#div_confPlugin')) || document;
  var champ = racine.querySelector('#span_plugin_install_date');
  if (!champ) return;
  champ.title = champ.textContent;
  champ.textContent = version;
})(<?php echo json_encode($version, JSON_HEX_TAG | JSON_HEX_AMP); ?>);
</script>
<?php
});
?>
