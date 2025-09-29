<?php

namespace app\api\command;

use app\api\service\EarningService;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class EarningTask extends Command
{
    protected function configure()
    {
        $this->setName('earning:task')
             ->setDescription('Execute earning distribution tasks');
    }

    protected function execute(Input $input, Output $output)
    {
        $output->writeln('Starting earning distribution tasks...');

        try {
            $results = EarningService::runDailyTasks();

            $output->writeln('Task Results:');
            $output->writeln('Generate Earnings: ' . $results['generate_earnings']['generated'] . ' generated');
            $output->writeln('Distribute Daily: ' . $results['distribute_daily']['distributed'] . ' distributed');
            $output->writeln('Distribute Referral: ' . $results['distribute_referral']['distributed'] . ' distributed');
            $output->writeln('Check Expired: ' . $results['check_expired']['completed'] . ' completed');
            $output->writeln('Update Statistics: ' . $results['update_statistics']['updated'] . ' updated');

            $output->writeln('All tasks completed successfully!');
        } catch (\Exception $e) {
            $output->writeln('Error: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}