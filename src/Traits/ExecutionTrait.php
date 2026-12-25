<?php

namespace Nip\Application\Traits;

use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Trait ExecutionTrait
 * @package Nip\Application\Traits
 */
trait ExecutionTrait
{

    /**
     * The array of terminating callbacks.
     *
     * @var callable[]
     */
    protected $terminatingCallbacks = [];

    /**
     * Throw an HttpException with the given data.
     *
     * @param int $code
     * @param string $message
     * @param array $headers
     * @return void
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     */


    /**
     * Throw an HttpException with the given data.
     *
     * @param int $code
     * @param string $message
     * @param array $headers
     *
     * @return void
     * @throws HttpException
     *
     */
    public function abort($code, $message = '', array $headers = [])
    {
        if ($code == 404) {
            throw new NotFoundHttpException($message);
        }

        throw new HttpException($code, $message, null, $headers);
    }

    /**
     * Register a terminating callback with the application.
     *
     * @param callable|string $callback
     * @return $this
     */
    public function terminating($callback)
    {
        $this->terminatingCallbacks[] = $callback;

        return $this;
    }

    /**
     * Terminate the application.
     *
     * @return void
     */
    public function terminate()
    {
        foreach ($this->terminatingCallbacks as $terminating) {
            $this->callTerminating($terminating);
        }
    }

    /**
     * @param callable|string $callback A callable, or the id of an invokable service
     * @return void
     */
    protected function callTerminating($callback)
    {
        // Applications may provide their own call() method
        if (method_exists($this, 'call')) {
            $this->call($callback);
            return;
        }

        if (is_string($callback) && !is_callable($callback)) {
            $callback = $this->get($callback);
        }

        call_user_func($callback);
    }
}
