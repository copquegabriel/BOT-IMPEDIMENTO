<?php
require_once __DIR__ . '/../lib/layout.php';
page_head('Privacidade e Termos', (bool)user());
?>
<div class="ph"><h1>Privacidade, termos de uso e cookies</h1></div>
<div class="prose">
  <h2>1. Quem somos</h2>
  <p>O <strong>Radar de Impedimentos</strong> é um serviço da <strong>Copque Solutions IA</strong> que exibe estatísticas de impedimentos de times das principais ligas da Europa, Brasil e Estados Unidos.</p>
  <h2>2. Dados que coletamos</h2>
  <p>Apenas nome de usuário e senha (armazenada de forma criptografada/hash) para o acesso ao painel. Não vendemos nem compartilhamos dados pessoais.</p>
  <h2>3. Cookies e armazenamento local</h2>
  <ul>
    <li><b>Cookie de sessão (essencial):</b> mantém você logado.</li>
    <li><b>Armazenamento local:</b> guarda sua escolha sobre cookies e quais alertas já foram exibidos.</li>
  </ul>
  <p>Não usamos cookies de publicidade nem de rastreamento de terceiros.</p>
  <h2>4. Notificações</h2>
  <p>Os alertas só são enviados se você permitir no navegador, e podem ser desativados a qualquer momento nas configurações do aparelho.</p>
  <h2>5. Termos de uso</h2>
  <p>As estatísticas são informativas, vêm de fontes de terceiros e podem conter atrasos ou erros. Não constituem recomendação de aposta ou garantia de resultado. O uso é de responsabilidade do usuário, maior de 18 anos quando aplicável.</p>
  <h2>6. Seus direitos (LGPD)</h2>
  <p>Você pode solicitar acesso, correção ou exclusão dos seus dados ao administrador do serviço.</p>
</div>
<p><a href="/">Voltar</a></p>
<?php page_foot();
