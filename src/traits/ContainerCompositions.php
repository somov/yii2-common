<?php
/**
 *
 * User: develop
 * Date: 04.07.2018
 */

namespace somov\common\traits;


use yii\helpers\ArrayHelper;

trait ContainerCompositions
{
    private $_cHolder = [];


    /**
     * @param string $class
     * @param array $config проверяется зависимости конструктора создаваемого экземпляра из массива конфигурации
     * если объект ранее создавался возвращается экземпляр из массива {$_cHolder}
     * @return object|mixed
     */
    protected function getComposition($class, $config = [])
    {
        if (isset($this->_cHolder[$class])) {
            return $this->_cHolder[$class];
        }
        $constructorParams = [];
        $reflection = new \ReflectionClass($class);
        if ($c = $reflection->getConstructor()) {
            $params = $c->getParameters();

            foreach ($params as $param) {
                if (($paramClass = self::getParameterClassName($param)) !== null) {
                    if ($dependency = ArrayHelper::remove($config, $paramClass)) {
                        $constructorParams[$param->name] = $dependency;
                    }
                } else {
                    if ($dependency = ArrayHelper::remove($config, $param->name)) {
                        $constructorParams[$param->name] = $dependency;
                    } else {
                        $constructorParams[$param->name] = null;
                    }
                }
            }

        }

        if (array_key_exists('config', $constructorParams)) {
            $constructorParams['config'] = $config;
        }

        $this->_cHolder[$class] = $reflection->newInstanceArgs($constructorParams);

        return $this->_cHolder[$class];
    }

    /**
     * Class name of the parameter type, null for builtin or missing types.
     * Replacement for ReflectionParameter::getClass(), deprecated since PHP 8.0.
     * @param \ReflectionParameter $param
     * @return string|null
     */
    private static function getParameterClassName(\ReflectionParameter $param)
    {
        $type = $param->getType();

        return ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) ? $type->getName() : null;
    }


    /**
     * @param callable $factory
     * @param $class
     * @param array $config
     * @return mixed
     */
    protected function getCompositionFromFactory($factory, $class, $config = [])
    {
        if (isset($this->_cHolder[$class])) {
            return $this->_cHolder[$class];
        }

        $argument[0] = $class;

        if (!empty($config)) {
            $argument[0] = $config + ['class' => $class];
        }

        $this->_cHolder[$class] = call_user_func_array($factory, $argument);

        return $this->_cHolder[$class];

    }


    /**
     * @param string|array $config
     * @return object
     */
    protected function getCompositionYii($config)
    {

        if (is_array($config)) {
            $class = ArrayHelper::getValue($config, 'class');
        } else {
            $class = $config;
            $config = [
                'class' => $config
            ];
        }

        if (isset($this->_cHolder[$class])) {
            return $this->_cHolder[$class];
        }

        $this->_cHolder[$class] = \Yii::createObject($config);
        return $this->_cHolder[$class];

    }

}