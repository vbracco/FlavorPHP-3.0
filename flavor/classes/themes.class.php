<?php
/* 	===========================
	FlavorPHP 2.0
	git repository: https://github.com/FlavorPHP/FlavorPHP-2.0

	FlavorPHP 2.0 is a free software licensed under the MIT license
	============================ */
?>
<?php

/**
 * Motor de plantillas (themes).
 *
 * La plantilla se compila a codigo PHP y se ejecuta con eval(). El archivo de
 * plantilla se considera codigo de confianza (lo escribe el desarrollador),
 * pero los VALORES asignados a la plantilla ($themes->nombre = $valor) son
 * datos y nunca deben poder convertirse en codigo:
 *
 *  - {nombre} y {arreglo.clave} en el texto se sustituyen por el valor
 *    codificado, de modo que '$', '{' y '}' del valor no se interpretan ni
 *    como interpolacion de PHP ni como etiquetas de la plantilla.
 *  - Todo valor se escapa para HTML (htmlspecialchars) al imprimirse con {nombre},
 *    {arreglo.clave} o {$nombre}. Para imprimir HTML de confianza sin escapar se
 *    usa el sufijo |raw: {nombre|raw}, {arreglo.clave|raw} o {$nombre|raw}.
 *  - {nombre} dentro de una etiqueta que genera codigo ({if}, {elseif},
 *    {block}, {header}, {helper::...}) se compila como una referencia a
 *    $this->vars[...] en lugar de pegar el valor dentro del codigo.
 */
class themes{
	// Marcadores internos. \x01 inicia un marcador y \x02 cierra los de variable.
	const MARK = "\x01";
	const MARK_END = "\x02";

	protected $registry;
	protected $path;
	protected $l10n;
	protected $html;
	protected $file;

	protected $output;
	protected $vars=array(); //variable para apilar las variables que se asignan a la plantilla
	protected $codeVars=array(); //expresiones PHP de las variables usadas dentro de etiquetas de codigo
	/** @var array<int, string> */
	protected $echoVars=array(); //expresiones PHP de las variables {$nombre} que se imprimen escapadas

	public function __construct(){
		$this->l10n = l10n::getInstance();
		$this->html = html::getInstance();
	}

	public function __set($name, $value){
		$this->vars[$name] = $value;
		return true;
	}

	public function remove($name) {
		unset($this->vars[$name]);
		return true;
	}

	//obtiene el contenido del tema ya con todos los valores sutituidos en las variables.
	public function fetch($file){
		$this->exec($file);
		return $this->output;
	}

	//muestra el contenido del tema ya con todos los valroes sustituidos en las variables.
	public function display($file){
		$this->exec($file);
		echo $this->output;
	}

	//corre el proceso de sustitucion de valores en las variables del theme y retorna todo en la variable $this->output para ser devuelto por: fetch o display
	public function exec($file){
		$this->file = $file;
		$this->codeVars = array();
		$this->echoVars = array();
		$this->output = file_get_contents($file);
		$this->registrar_vars();
		$this->l10n();
		$this->eval_control_structures();
		$this->runHelpers();

		// Marcadores de variables de codigo que no quedaron dentro de una etiqueta valida.
		$this->output = preg_replace('/'.self::MARK.'V\d+'.self::MARK_END.'/', '', $this->output);
		// {$nombre}: se imprime escapado, concatenado dentro del echo "...".
		$this->output = preg_replace_callback('/'.self::MARK.'E(\d+)'.self::MARK_END.'/', function($m){
			return '".$this->escape('.$this->echo_expression((int)$m[1]).')."';
		}, $this->output);
		// Los valores de texto quedan dentro de echo "...": se restauran escapados para esa cadena.
		$this->output = $this->decode_text($this->output, true);

		ob_start();eval($this->output);
		$this->output = ob_get_clean();
	}

	protected function eval_control_structures(){
		//finding {header *}
		preg_match_all("/{header ([^}]+?)}/s",$this->output,$out);
		$headers = '';
		foreach ($out[1] as $o)
			$headers .= 'header('.$this->header_expression($o).");\n";

		$this->output = preg_replace("/{header [^}]+?}/s","",$this->output);

		//fake scape
		$this->output = $this->quotemeta($this->output);
		$this->output = "echo \"".str_replace('"','\"',trim($this->output))."\";";

		$this->output = $headers.trim($this->output);

		//finding IFs sentences and converting to php code
		$this->output = preg_replace_callback("/{if ([^}]+)}/", function($arr){
			return '";if('.$this->template_expression($arr[1]).'){echo"';
		}, $this->output);
		$this->output = preg_replace("/{else}/","\";}else{echo\"",$this->output);
		$this->output = preg_replace_callback("/{elseif ([^}]+)}/", function($arr){
			return '";}elseif('.$this->template_expression($arr[1]).'){echo"';
		}, $this->output);
		$this->output = preg_replace("/{\/if}/","\";} echo \"",$this->output);

		//finding FOREACHs or BLOCKs sentences and converting to php code
		$this->output = preg_replace_callback("/{block ([^}]+) as ([^}]+)=>[\$]([^}]+)}/", function($arr){
			return '";foreach('.$this->template_expression($arr[1]).' as '.$this->template_expression($arr[2])
				.'=>$this->vars[\''.$this->template_expression($arr[3]).'\']){echo"';
		}, $this->output);
		$this->output = preg_replace_callback("/{block ([^}]+) as ([^}]+)}/", function($arr){
			return '";foreach('.$this->template_expression($arr[1]).' as '.$this->template_expression($arr[2]).'){echo"';
		}, $this->output);
		$this->output = preg_replace("/{\/block}/","\";} echo \"",$this->output);

		//Converting the $this->vars[\'variable\'] format to {$this->vars['variable']}
		$this->output = preg_replace("/[\$]this->vars\[\\\'([^ \.\\\]+)\\\'\]/","{\$this->vars['$1']}",$this->output);
	}

	//Convierte la condicion/expresion de {if}, {elseif} y {block} a codigo PHP:
	//  $variable       -> $this->vars['variable']
	//  $arreglo.clave  -> $this->vars['arreglo']['clave']
	protected function template_expression($expr){
		$expr = preg_replace(
			array('/\$([a-zA-Z0-9_]+)/s', '/\$this->vars\[\'([a-zA-Z0-9_]+)\'\]\.([a-zA-Z0-9_]+)/s'),
			array('$this->vars[\'$1\']', '$this->vars[\'$1\'][\'$2\']'),
			$expr
		);
		return $this->resolve_code_vars(stripslashes($expr));
	}

	//sustituye las variables en el output del template
	protected function registrar_vars(){
		// {variable} dentro de etiquetas que se compilan a PHP: se marcan para
		// compilarse como $this->vars[...] y no como el valor pegado en el codigo.
		$this->output = preg_replace_callback(
			'/\{(?:if |elseif |block |header |helper::)(?:[^{}]|\{[^{}]*\})*\}/s',
			function($m){ return $this->mark_code_vars($m[0]); },
			$this->output
		);

		foreach($this->vars as $k=>$v){
			if(is_array($v)){
				//Si es un arreglo, se intenta procesar un nivel mas adentro para sustituir en el theme por lo que tenga: nombredearreglo.dato
				foreach($v as $_k=>$_v)
					if(!is_array($_v) && $this->is_printable($_v)){
						$this->output = str_replace('{'.$k.'.'.$_k.'|raw}',$this->encode_text((string)$_v),$this->output);
						$this->output = str_replace('{'.$k.'.'.$_k.'}',$this->encode_text($this->escape($_v)),$this->output);
					}
			}elseif($this->is_printable($v)){
				// sustituimos directamente las variables {variable}, escapadas salvo con |raw
				$this->output = str_replace('{'.$k.'|raw}',$this->encode_text((string)$v),$this->output);
				$this->output = str_replace('{'.$k.'}',$this->encode_text($this->escape($v)),$this->output);
			}
		}

		//{$key}, {$array.key} y {$array.key.key}: se imprimen escapados
		$this->output = preg_replace_callback(
			'/{\$([^ \.}|]+)(?:\.([^ \.}|]+))?(?:\.([^ \.}|]+))?}/s',
			function($m){
				$expression = '$this->vars['.var_export($m[1], true).']';
				foreach(array_slice($m, 2) as $key){
					if($key !== '') $expression .= '['.var_export($key, true).']';
				}
				$this->echoVars[] = $expression;
				return self::MARK.'E'.(count($this->echoVars) - 1).self::MARK_END;
			},
			$this->output
		);

		//replacing {$key|raw} format by $this->vars['key'] (sin escapar)
		//replacing  {$array.key|raw} format by $this->vars['array']['key']
		$patrones = array(
			'/{\$([^ \.}|]+)\|raw}/s',
			'/{\$([^ \.}|]+)\.([^ \.}|]+)\|raw}/s',
			'/{\$([^ \.}|]+)\.([^ \.}|]+)\.([^ \.}|]+)\|raw}/s'
		);
		$reemplazos = array(
			"{\$this->vars['$1']}",
			"{\$this->vars['$1']['$2']}",
			"{\$this->vars['$1']['$2']['$3']}"
		);
		$this->output = preg_replace($patrones, $reemplazos, $this->output);
	}

	protected function echo_expression($index){
		return isset($this->echoVars[$index]) ? $this->echoVars[$index] : 'null';
	}

	//Escapa un valor para imprimirlo en HTML.
	public function escape($value){
		if(is_array($value)) return 'Array';
		if(is_object($value) && !method_exists($value, '__toString')) return '';
		return e($value);
	}

	//Dentro de una etiqueta de codigo, cambia {variable} y {arreglo.clave} por un marcador
	//que despues se compila como una referencia a $this->vars.
	protected function mark_code_vars($tag){
		$body = substr($tag, 1, -1);

		foreach($this->vars as $k=>$v){
			if(is_array($v)){
				foreach($v as $_k=>$_v)
					if(!is_array($_v) && strpos($body, '{'.$k.'.'.$_k.'}') !== false)
						$body = str_replace('{'.$k.'.'.$_k.'}', $this->code_var_marker('$this->vars['.var_export($k, true).']['.var_export($_k, true).']'), $body);
			}elseif(strpos($body, '{'.$k.'}') !== false){
				$body = str_replace('{'.$k.'}', $this->code_var_marker('$this->vars['.var_export($k, true).']'), $body);
			}
		}
		return '{'.$body.'}';
	}

	protected function code_var_marker($expression){
		$this->codeVars[] = $expression;
		return self::MARK.'V'.(count($this->codeVars) - 1).self::MARK_END;
	}

	//Sustituye los marcadores de variable en codigo PHP ya generado. Fuera de una cadena
	//se usa la expresion; dentro de '...' o "..." se concatena, asi el valor nunca
	//se interpreta como codigo.
	protected function resolve_code_vars($code){
		if(strpos($code, self::MARK.'V') === false) return $code;

		$result = '';
		$quote = null;
		$len = strlen($code);
		for($i = 0; $i < $len; $i++){
			$c = $code[$i];
			if($c === self::MARK && preg_match('/\G'.self::MARK.'V(\d+)'.self::MARK_END.'/', $code, $m, 0, $i)){
				$expression = isset($this->codeVars[(int)$m[1]]) ? $this->codeVars[(int)$m[1]] : 'null';
				$result .= $quote === null ? '('.$expression.')' : $quote.'.'.$expression.'.'.$quote;
				$i += strlen($m[0]) - 1;
				continue;
			}
			if($quote !== null && $c === '\\' && $i + 1 < $len){
				$result .= $c.$code[++$i];
				continue;
			}
			if($c === '"' || $c === "'"){
				if($quote === null) $quote = $c;
				elseif($quote === $c) $quote = null;
			}
			$result .= $c;
		}
		return $result;
	}

	//Construye el argumento de header() a partir del texto de {header ...}.
	protected function header_expression($text){
		$parts = preg_split('/'.self::MARK.'V(\d+)'.self::MARK_END.'/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
		$expression = array();
		foreach($parts as $i => $part){
			if($i % 2){
				$expression[] = isset($this->codeVars[(int)$part]) ? '(string)'.$this->codeVars[(int)$part] : "''";
			}elseif($part !== ''){
				$expression[] = var_export($this->decode_text($part, false), true);
			}
		}
		return $expression ? implode('.', $expression) : "''";
	}

	//Codifica un valor para insertarlo como texto en la plantilla: '$', '{' y '}' se
	//reemplazan por marcadores para que no sean interpolacion de PHP ni etiquetas.
	protected function encode_text($str){
		return strtr($str, array(
			self::MARK => self::MARK.'S',
			'$' => self::MARK.'D',
			'{' => self::MARK.'L',
			'}' => self::MARK.'R',
		));
	}

	//Restaura los marcadores de encode_text(). Con $inString el resultado queda escapado
	//para ir dentro de una cadena PHP entre comillas dobles.
	protected function decode_text($str, $inString){
		return strtr($str, array(
			self::MARK.'S' => self::MARK,
			self::MARK.'D' => $inString ? '\\$' : '$',
			self::MARK.'L' => '{',
			self::MARK.'R' => '}',
		));
	}

	protected function is_printable($value){
		return is_scalar($value) || is_null($value) || (is_object($value) && method_exists($value, '__toString'));
	}

	//Utiliza gettext
	protected function l10n(){
		$patron = "/{__\((?:'|\")([^\)]+?)(?:'|\")\)}/s";
		preg_match_all($patron,$this->output,$out);

		foreach($out[1] as $k=>$v){
			$this->output = str_replace($out[0][$k],$this->encode_text((string)$this->l10n->__($v)),$this->output);
		}
	}

	protected function quotemeta($str){
		return str_replace("\\", "\\\\", $str);
	}

	protected function unquotemeta($str){
		return $str;
	}

	protected function runHelpers(){
		# {helper::html->function()}
		/*
			- [2] - helper
			- [3] - action
			- [4] - params (string)
		*/
		$regexp = "/{(helper)::(\w+)->(\w+)\((.+?)?\)}/";
		$this->output = preg_replace_callback($regexp, function($matches){
			if(!file_exists(Absolute_Path.'flavor'.DIRSEP.'helpers'.DIRSEP.$matches[2].".helper.php"))
				return '';

			$params = isset($matches[4]) ? $this->resolve_code_vars(stripslashes($matches[4])) : '';
			return '"; echo $this->'.$matches[2].'->'.$matches[3].'( '.$params.' ); echo "';
		}, $this->output);
	}
}
