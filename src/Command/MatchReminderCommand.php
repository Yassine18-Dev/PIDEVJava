<?php
namespace App\Command;
use App\Service\MatchReminderService;use Symfony\Component\Console\Attribute\AsCommand;use Symfony\Component\Console\Command\Command;use Symfony\Component\Console\Input\InputInterface;use Symfony\Component\Console\Output\OutputInterface;
#[AsCommand(name:'app:match:send-reminders',description:'Envoie les rappels email des matchs dans moins d’une heure')]
class MatchReminderCommand extends Command{public function __construct(private MatchReminderService $service){parent::__construct();} protected function execute(InputInterface $input,OutputInterface $output):int{$n=$this->service->sendUpcomingReminders();$output->writeln($n.' email(s) de rappel envoyé(s).');return Command::SUCCESS;}}
