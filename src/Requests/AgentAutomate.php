<?php

declare(strict_types=1);

namespace JustSteveKing\Tabstack\Requests;

final readonly class AgentAutomate
{
    /**
     * @param string $task The task description in natural language
     * @param mixed|null $data JSON data to provide context for form filling or complex tasks
     * @param GeoTarget|null $geoTarget Optional geotargeting parameters for proxy requests
     * @param string|null $guardrails Safety constraints for execution
     * @param bool|null $interactive Enable interactive mode to allow human-in-the-loop input during task execution
     * @param int|null $maxIterations Maximum task iterations
     * @param int|null $maxValidationAttempts Maximum validation attempts
     * @param string|null $url Starting URL for the task
     * @param list<string>|null $trustedHostnames Hosts where the action firewall is bypassed. WARNING: only list hosts you fully trust — bypassing the firewall exposes the agent to prompt injection.
     * @param bool|null $unsafeMode Disable the action firewall entirely. WARNING: removes injection protections for every host; use only in fully trusted environments.
     */
    public function __construct(
        public string $task,
        public mixed $data = null,
        public ?GeoTarget $geoTarget = null,
        public ?string $guardrails = null,
        public ?bool $interactive = null,
        public ?int $maxIterations = null,
        public ?int $maxValidationAttempts = null,
        public ?string $url = null,
        public ?array $trustedHostnames = null,
        public ?bool $unsafeMode = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = ['task' => $this->task];

        if (null !== $this->data) {
            $payload['data'] = $this->data;
        }

        if ($this->geoTarget instanceof GeoTarget) {
            $payload['geo_target'] = $this->geoTarget->toArray();
        }

        if (null !== $this->guardrails) {
            $payload['guardrails'] = $this->guardrails;
        }

        if (null !== $this->interactive) {
            $payload['interactive'] = $this->interactive;
        }

        if (null !== $this->maxIterations) {
            $payload['maxIterations'] = $this->maxIterations;
        }

        if (null !== $this->maxValidationAttempts) {
            $payload['maxValidationAttempts'] = $this->maxValidationAttempts;
        }

        if (null !== $this->url) {
            $payload['url'] = $this->url;
        }

        if (null !== $this->trustedHostnames) {
            $payload['trusted_hostnames'] = $this->trustedHostnames;
        }

        if (null !== $this->unsafeMode) {
            $payload['unsafe_mode'] = $this->unsafeMode;
        }

        return $payload;
    }
}
