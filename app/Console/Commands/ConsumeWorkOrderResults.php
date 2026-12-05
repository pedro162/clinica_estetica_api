<?php

namespace App\Console\Commands;

use App\Application\Services\WorkOrder\ProcessWorkOrderResultService;
use App\Infrastructure\Messaging\RabbitMQ\RabbitMQConnectionFactory;
use App\Infrastructure\Messaging\RabbitMQ\RabbitMQTopology;
use Illuminate\Console\Command;
use PhpAmqpLib\Message\AMQPMessage;
use Throwable;

class ConsumeWorkOrderResults extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'integration:consume-work-order-results';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Consume Work Order integration results';

    /**
     * Execute the console command.
     */
    public function handle(
        RabbitMQConnectionFactory $factory,
        RabbitMQTopology $topology,
        ProcessWorkOrderResultService $processor
    ): int {
        $connection = $factory->create();
        $channel = $connection->channel();

        try {
            $topology->declare($channel);

            $channel->basic_qos(
                null,
                config('work_order_messaging.prefetch'),
                null
            );

            $queue = config('work_order_messaging.results.queue');

            $channel->basic_consume(
                $queue,
                '',
                false,
                false,
                false,
                false,
                function (AMQPMessage $message) use ($processor) {
                    try {
                        $event = json_decode(
                            $message->getBody(),
                            true,
                            512,
                            JSON_THROW_ON_ERROR
                        );

                        $processor->execute($event);

                        $message->ack();
                    } catch (Throwable $exception) {
                        report($exception);

                        // Initial policy: dead-letter failures.
                        $message->nack(false, false);
                    }
                }
            );

            $this->info('Listening for Work Order results...');

            while ($channel->is_consuming()) {
                $channel->wait();
            }

            return self::SUCCESS;
        } finally {
            $channel->close();
            $connection->close();
        }
    }
}
